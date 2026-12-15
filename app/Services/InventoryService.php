<?php

namespace App\Services;

use App\Exceptions\IdempotencyConflictException;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Điểm duy nhất thay đổi tồn kho 3 lớp (on_hand / reserved / available).
 *
 * Quy ước sổ cái inventory_transactions: quantity_before/after là tồn
 * KHẢ DỤNG (available = on_hand - reserved) trước/sau biến động,
 * quantity_change là chênh lệch available (âm khi giữ chỗ, dương khi
 * giải phóng/nhập, 0 khi fulfill vì available không đổi).
 * quantity_available là cột generated — không bao giờ ghi trực tiếp.
 */
class InventoryService
{
    public const TYPE_IMPORT = 'IMPORT';
    public const TYPE_ADJUSTMENT = 'ADJUSTMENT';
    public const TYPE_ORDER_RESERVED = 'ORDER_RESERVED';
    public const TYPE_ORDER_RELEASED = 'ORDER_RELEASED';
    public const TYPE_ORDER_FULFILLED = 'ORDER_FULFILLED';
    public const TYPE_RETURN = 'RETURN';
    // transaction_type là varchar(64) không enum/check ở DB nên bổ sung
    // các type dưới đây không cần đổi schema.
    public const TYPE_EXPORT = 'EXPORT';
    public const TYPE_DAMAGE = 'DAMAGE';
    public const TYPE_TRANSFER_OUT = 'TRANSFER_OUT';
    public const TYPE_TRANSFER_IN = 'TRANSFER_IN';

    public const TYPES = [
        self::TYPE_IMPORT, self::TYPE_EXPORT, self::TYPE_DAMAGE,
        self::TYPE_ADJUSTMENT, self::TYPE_ORDER_RESERVED,
        self::TYPE_ORDER_RELEASED, self::TYPE_ORDER_FULFILLED,
        self::TYPE_RETURN, self::TYPE_TRANSFER_OUT, self::TYPE_TRANSFER_IN,
    ];

    /** Tiền tố reference_type lưu dấu idempotency khi client không gửi reference riêng. */
    public const IDEMPOTENCY_REFERENCE_PREFIX = 'idempotency:';

    /** Nhập kho: tăng on_hand (tạo dòng inventory nếu chưa có). */
    public function importStock(int $variantId, int $warehouseId, int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null): Inventory
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($variantId, $warehouseId, $quantity, $referenceType, $referenceId, $userId, $reason) {
            $inventory = $this->lockOrCreate($variantId, $warehouseId);
            $before = $this->available($inventory);
            $inventory->quantity_on_hand += $quantity;
            $inventory->save();
            $this->log($inventory, self::TYPE_IMPORT, $quantity, $before, $before + $quantity, $referenceType, $referenceId, $userId, $reason);

            return $inventory->refresh();
        });
    }

    /** Nhập lại hàng khách trả (đã kiểm tra): tăng on_hand, sổ cái RETURN. */
    public function returnStock(int $variantId, int $warehouseId, int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null): Inventory
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($variantId, $warehouseId, $quantity, $referenceType, $referenceId, $userId, $reason) {
            $inventory = $this->lockOrCreate($variantId, $warehouseId);
            $before = $this->available($inventory);
            $inventory->quantity_on_hand += $quantity;
            $inventory->save();
            $this->log($inventory, self::TYPE_RETURN, $quantity, $before, $before + $quantity, $referenceType, $referenceId, $userId, $reason ?? 'Khách trả hàng, nhập lại kho');

            return $inventory->refresh();
        });
    }

    /** Điều chỉnh on_hand theo delta có dấu; không được xuống dưới reserved. */
    public function adjustStock(int $variantId, int $warehouseId, int $delta, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null): Inventory
    {
        if ($delta === 0) {
            throw new InvalidArgumentException('Delta điều chỉnh tồn kho phải khác 0.');
        }

        return DB::transaction(function () use ($variantId, $warehouseId, $delta, $referenceType, $referenceId, $userId, $reason) {
            $inventory = $this->lock($variantId, $warehouseId);
            $newOnHand = $inventory->quantity_on_hand + $delta;
            if ($newOnHand < $inventory->quantity_reserved || $newOnHand < 0) {
                throw new DomainException("Điều chỉnh {$delta} khiến tồn vật lý ({$newOnHand}) nhỏ hơn tồn giữ chỗ ({$inventory->quantity_reserved}).");
            }
            $before = $this->available($inventory);
            $inventory->quantity_on_hand = $newOnHand;
            $inventory->save();
            $this->log($inventory, self::TYPE_ADJUSTMENT, $delta, $before, $before + $delta, $referenceType, $referenceId, $userId, $reason);

            return $inventory->refresh();
        });
    }

    /** Giữ chỗ cho đơn: tăng reserved, chống bán vượt tồn bằng lockForUpdate. */
    public function reserve(int $variantId, int $quantity, int $warehouseId, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null): Inventory
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($variantId, $quantity, $warehouseId, $referenceType, $referenceId, $userId) {
            $inventory = $this->lock($variantId, $warehouseId);
            $available = $this->available($inventory);
            if ($available < $quantity) {
                throw new DomainException("Không đủ tồn khả dụng cho biến thể #{$variantId} tại kho #{$warehouseId}: cần {$quantity}, còn {$available}.");
            }
            $inventory->quantity_reserved += $quantity;
            $inventory->save();
            $this->log($inventory, self::TYPE_ORDER_RESERVED, -$quantity, $available, $available - $quantity, $referenceType, $referenceId, $userId, null);

            return $inventory->refresh();
        });
    }

    /** Giải phóng giữ chỗ (hủy đơn): giảm reserved, không bao giờ âm. */
    public function release(int $variantId, int $quantity, int $warehouseId, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null): Inventory
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($variantId, $quantity, $warehouseId, $referenceType, $referenceId, $userId) {
            $inventory = $this->lock($variantId, $warehouseId);
            if ($inventory->quantity_reserved < $quantity) {
                throw new DomainException("Không thể giải phóng {$quantity} cho biến thể #{$variantId}: chỉ đang giữ {$inventory->quantity_reserved} (có thể đã giải phóng trước đó).");
            }
            $before = $this->available($inventory);
            $inventory->quantity_reserved -= $quantity;
            $inventory->save();
            $this->log($inventory, self::TYPE_ORDER_RELEASED, $quantity, $before, $before + $quantity, $referenceType, $referenceId, $userId, null);

            return $inventory->refresh();
        });
    }

    /** Xuất kho khi giao thành công: giảm cả on_hand và reserved. */
    public function fulfill(int $variantId, int $quantity, int $warehouseId, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null): Inventory
    {
        $this->assertPositive($quantity);

        return DB::transaction(function () use ($variantId, $quantity, $warehouseId, $referenceType, $referenceId, $userId) {
            $inventory = $this->lock($variantId, $warehouseId);
            if ($inventory->quantity_reserved < $quantity || $inventory->quantity_on_hand < $quantity) {
                throw new DomainException("Không thể fulfill {$quantity} cho biến thể #{$variantId}: on_hand={$inventory->quantity_on_hand}, reserved={$inventory->quantity_reserved}.");
            }
            $available = $this->available($inventory);
            $inventory->quantity_on_hand -= $quantity;
            $inventory->quantity_reserved -= $quantity;
            $inventory->save();
            // Available không đổi khi fulfill nên quantity_change = 0.
            $this->log($inventory, self::TYPE_ORDER_FULFILLED, 0, $available, $available, $referenceType, $referenceId, $userId, "Xuất kho {$quantity} sản phẩm");

            return $inventory->refresh();
        });
    }

    /**
     * Biến động kho qua API admin: import/export/damage/return.
     * Transaction + lockForUpdate, ghi sổ cái bất biến, không âm,
     * không giảm on_hand xuống dưới reserved. Nhập/hoàn hàng chỉ vào
     * kho active; xuất/hỏng được phép ở kho inactive (dọn kho).
     *
     * Idempotency (không đổi schema): khi có $idempotencyKey, kiểm tra
     * bút toán gốc trong cùng transaction sau khi đã khóa dòng tồn:
     *  - client gửi kèm reference_type+reference_id: cặp reference đó
     *    là khóa duy nhất theo (variant, warehouse, transaction_type);
     *  - không gửi reference: lưu reference_type =
     *    'idempotency:'.sha256(user|operation|variant|warehouse|key).
     * Gửi lại cùng key + cùng payload trả bản ghi gốc
     * (idempotent_replay=true), không cộng/trừ lần hai; cùng key khác
     * số lượng ném IdempotencyConflictException. Không gửi key thì
     * reference chỉ là liên kết, không chống trùng.
     *
     * @return array{inventory: Inventory, transaction: InventoryTransaction, idempotent_replay: bool}
     */
    public function recordMovement(string $operation, int $variantId, int $warehouseId, int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null, ?string $idempotencyKey = null): array
    {
        [$type, $delta] = match ($operation) {
            'import' => [self::TYPE_IMPORT, $quantity],
            'return' => [self::TYPE_RETURN, $quantity],
            'export' => [self::TYPE_EXPORT, -$quantity],
            'damage' => [self::TYPE_DAMAGE, -$quantity],
            default => throw new InvalidArgumentException("Thao tác tồn kho không hợp lệ: {$operation}."),
        };
        $this->assertPositive($quantity);
        $this->assertReason($reason, $operation);
        $this->assertVariantUsable($variantId);
        $this->assertWarehouseUsable($warehouseId, mustBeActive: $delta > 0);

        return DB::transaction(function () use ($operation, $type, $delta, $variantId, $warehouseId, $referenceType, $referenceId, $userId, $reason, $idempotencyKey) {
            $inventory = $this->lockOrCreate($variantId, $warehouseId);
            [$storedType, $storedId] = $this->storedReference($operation, $variantId, (string) $warehouseId, $referenceType, $referenceId, $userId, $idempotencyKey);

            if ($idempotencyKey !== null && ($existing = $this->findIdempotent($variantId, $warehouseId, $type, $storedType, $storedId))) {
                $this->assertSamePayload($existing, $delta);

                return ['inventory' => $inventory->refresh(), 'transaction' => $existing, 'idempotent_replay' => true];
            }

            $transaction = $this->applyDelta($inventory, $type, $delta, $storedType, $storedId, $userId, $reason);

            return ['inventory' => $inventory->refresh(), 'transaction' => $transaction, 'idempotent_replay' => false];
        });
    }

    /** Xuất kho thủ công (không phải fulfill đơn): giảm on_hand, sổ cái EXPORT. */
    public function exportStock(int $variantId, int $warehouseId, int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null): Inventory
    {
        return $this->recordMovement('export', $variantId, $warehouseId, $quantity, $referenceType, $referenceId, $userId, $reason)['inventory'];
    }

    /** Hàng hỏng/hao hụt: giảm on_hand, sổ cái DAMAGE, bắt buộc lý do. */
    public function damageStock(int $variantId, int $warehouseId, int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null): Inventory
    {
        return $this->recordMovement('damage', $variantId, $warehouseId, $quantity, $referenceType, $referenceId, $userId, $reason)['inventory'];
    }

    /**
     * Điều chỉnh kiểm kê qua API: đúng một trong $delta (có dấu, khác 0)
     * hoặc $setOnHand (tồn vật lý đích, >= reserved). Bắt buộc lý do.
     * Set về đúng số hiện tại (không phải replay) bị chặn 422 ở API.
     * Giá trị đích được ghi kèm reason dạng [set_on_hand=N] để đối
     * chiếu payload khi replay idempotency (schema không có cột riêng).
     *
     * @return array{inventory: Inventory, transaction: InventoryTransaction, idempotent_replay: bool}
     */
    public function recordAdjustment(int $variantId, int $warehouseId, ?int $delta, ?int $setOnHand, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null, ?string $idempotencyKey = null): array
    {
        if (($delta === null) === ($setOnHand === null)) {
            throw new InvalidArgumentException('Điều chỉnh tồn kho cần đúng một trong delta hoặc set_on_hand.');
        }
        if ($delta === 0) {
            throw new InvalidArgumentException('Delta điều chỉnh tồn kho phải khác 0.');
        }
        if ($setOnHand !== null && $setOnHand < 0) {
            throw new InvalidArgumentException('Tồn vật lý đích không được âm.');
        }
        $this->assertReason($reason, 'adjustment');
        $this->assertVariantUsable($variantId);
        $this->assertWarehouseUsable($warehouseId, mustBeActive: false);
        $storedReason = $setOnHand !== null ? trim((string) $reason)." [set_on_hand={$setOnHand}]" : $reason;

        return DB::transaction(function () use ($variantId, $warehouseId, $delta, $setOnHand, $referenceType, $referenceId, $userId, $storedReason, $idempotencyKey) {
            $inventory = $this->lockOrCreate($variantId, $warehouseId);
            [$storedType, $storedId] = $this->storedReference('adjustment', $variantId, (string) $warehouseId, $referenceType, $referenceId, $userId, $idempotencyKey);

            if ($idempotencyKey !== null && ($existing = $this->findIdempotent($variantId, $warehouseId, self::TYPE_ADJUSTMENT, $storedType, $storedId))) {
                if ($delta !== null) {
                    $this->assertSamePayload($existing, $delta);
                } elseif (! preg_match('/\[set_on_hand=(\d+)\]$/', (string) $existing->reason, $m) || (int) $m[1] !== $setOnHand) {
                    throw new IdempotencyConflictException('Idempotency key/reference đã dùng cho một điều chỉnh set_on_hand khác.');
                }

                return ['inventory' => $inventory->refresh(), 'transaction' => $existing, 'idempotent_replay' => true];
            }

            $effectiveDelta = $delta ?? ($setOnHand - $inventory->quantity_on_hand);
            if ($effectiveDelta === 0) {
                throw new DomainException('Tồn vật lý hiện tại đã bằng giá trị đích, không có gì để điều chỉnh.');
            }
            $transaction = $this->applyDelta($inventory, self::TYPE_ADJUSTMENT, $effectiveDelta, $storedType, $storedId, $userId, $storedReason);

            return ['inventory' => $inventory->refresh(), 'transaction' => $transaction, 'idempotent_replay' => false];
        });
    }

    /**
     * Chuyển kho nguyên tử: khóa cả hai dòng theo thứ tự warehouse_id
     * tăng dần (chống deadlock khi chuyển ngược chiều đồng thời),
     * không chuyển quá available của kho nguồn, ghi TRANSFER_OUT +
     * TRANSFER_IN cùng reference. Thất bại bất kỳ bước nào rollback
     * cả hai phía (kể cả dòng tồn đích vừa tạo). Kho đích phải active;
     * kho nguồn inactive vẫn chuyển ra được để dọn kho.
     *
     * @return array{source: Inventory, destination: Inventory, transactions: array{out: InventoryTransaction, in: InventoryTransaction}, idempotent_replay: bool}
     */
    public function transferStock(int $variantId, int $fromWarehouseId, int $toWarehouseId, int $quantity, ?string $referenceType = null, ?int $referenceId = null, ?int $userId = null, ?string $reason = null, ?string $idempotencyKey = null): array
    {
        $this->assertPositive($quantity);
        if ($fromWarehouseId === $toWarehouseId) {
            throw new InvalidArgumentException('Kho nguồn và kho đích phải khác nhau.');
        }
        $this->assertReason($reason, 'transfer');
        $this->assertVariantUsable($variantId);
        $this->assertWarehouseUsable($fromWarehouseId, mustBeActive: false);
        $this->assertWarehouseUsable($toWarehouseId, mustBeActive: true);

        return DB::transaction(function () use ($variantId, $fromWarehouseId, $toWarehouseId, $quantity, $referenceType, $referenceId, $userId, $reason, $idempotencyKey) {
            foreach ([$fromWarehouseId, $toWarehouseId] as $warehouseId) {
                Inventory::firstOrCreate(
                    ['product_variant_id' => $variantId, 'warehouse_id' => $warehouseId],
                    ['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'reorder_point' => 0]
                );
            }
            $locked = Inventory::query()
                ->where('product_variant_id', $variantId)
                ->whereIn('warehouse_id', [$fromWarehouseId, $toWarehouseId])
                ->orderBy('warehouse_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('warehouse_id');
            $source = $locked->get($fromWarehouseId);
            $destination = $locked->get($toWarehouseId);

            [$storedType, $storedId] = $this->storedReference('transfer', $variantId, "{$fromWarehouseId}>{$toWarehouseId}", $referenceType, $referenceId, $userId, $idempotencyKey);

            if ($idempotencyKey !== null) {
                $existingOut = $this->findIdempotent($variantId, $fromWarehouseId, self::TYPE_TRANSFER_OUT, $storedType, $storedId);
                $existingIn = $this->findIdempotent($variantId, $toWarehouseId, self::TYPE_TRANSFER_IN, $storedType, $storedId);
                if ($existingOut || $existingIn) {
                    if (! $existingOut || ! $existingIn) {
                        throw new IdempotencyConflictException('Reference chuyển kho đã tồn tại một phía, không thể phát lại an toàn.');
                    }
                    $this->assertSamePayload($existingOut, -$quantity);
                    $this->assertSamePayload($existingIn, $quantity);

                    return [
                        'source' => $source->refresh(), 'destination' => $destination->refresh(),
                        'transactions' => ['out' => $existingOut, 'in' => $existingIn],
                        'idempotent_replay' => true,
                    ];
                }
            }

            if ($this->available($source) < $quantity) {
                throw new DomainException("Không đủ tồn khả dụng để chuyển kho: cần {$quantity}, kho nguồn còn {$this->available($source)} (on_hand={$source->quantity_on_hand}, reserved={$source->quantity_reserved}).");
            }
            $out = $this->applyDelta($source, self::TYPE_TRANSFER_OUT, -$quantity, $storedType, $storedId, $userId, $reason);
            $in = $this->applyDelta($destination, self::TYPE_TRANSFER_IN, $quantity, $storedType, $storedId, $userId, $reason);

            return [
                'source' => $source->refresh(), 'destination' => $destination->refresh(),
                'transactions' => ['out' => $out, 'in' => $in],
                'idempotent_replay' => false,
            ];
        });
    }

    /** Cập nhật ngưỡng cảnh báo tồn thấp (không đổi số lượng nên không ghi sổ cái). */
    public function updateReorderPoint(int $variantId, int $warehouseId, int $reorderPoint): Inventory
    {
        if ($reorderPoint < 0) {
            throw new InvalidArgumentException('reorder_point không được âm.');
        }
        $this->assertVariantUsable($variantId);
        $this->assertWarehouseUsable($warehouseId, mustBeActive: false);

        return DB::transaction(function () use ($variantId, $warehouseId, $reorderPoint) {
            $inventory = $this->lockOrCreate($variantId, $warehouseId);
            $inventory->reorder_point = $reorderPoint;
            $inventory->save();

            return $inventory->refresh();
        });
    }

    /** Áp delta on_hand lên dòng đã khóa + ghi sổ cái; chặn âm/dưới reserved. */
    private function applyDelta(Inventory $inventory, string $type, int $delta, ?string $referenceType, ?int $referenceId, ?int $userId, ?string $reason): InventoryTransaction
    {
        $newOnHand = $inventory->quantity_on_hand + $delta;
        if ($newOnHand < 0 || $newOnHand < $inventory->quantity_reserved) {
            throw new DomainException("Thao tác {$type} {$delta} khiến tồn vật lý ({$newOnHand}) nhỏ hơn tồn giữ chỗ ({$inventory->quantity_reserved}) hoặc âm.");
        }
        $before = $this->available($inventory);
        $inventory->quantity_on_hand = $newOnHand;
        $inventory->save();

        return $this->log($inventory, $type, $delta, $before, $before + $delta, $referenceType, $referenceId, $userId, $reason);
    }

    /** @return array{0: ?string, 1: ?int} reference thực lưu vào sổ cái */
    private function storedReference(string $operation, int $variantId, string $warehouseScope, ?string $referenceType, ?int $referenceId, ?int $userId, ?string $idempotencyKey): array
    {
        if ($idempotencyKey === null || $referenceType !== null) {
            return [$referenceType, $referenceId];
        }

        return [self::IDEMPOTENCY_REFERENCE_PREFIX.hash('sha256', implode('|', [
            $userId ?? 0, $operation, $variantId, $warehouseScope, $idempotencyKey,
        ])), null];
    }

    private function findIdempotent(int $variantId, int $warehouseId, string $type, ?string $referenceType, ?int $referenceId): ?InventoryTransaction
    {
        return InventoryTransaction::query()
            ->where('product_variant_id', $variantId)
            ->where('warehouse_id', $warehouseId)
            ->where('transaction_type', $type)
            ->where('reference_type', $referenceType)
            ->when($referenceId === null, fn ($q) => $q->whereNull('reference_id'), fn ($q) => $q->where('reference_id', $referenceId))
            ->orderBy('id')
            ->first();
    }

    private function assertSamePayload(InventoryTransaction $existing, int $expectedChange): void
    {
        if ($existing->quantity_change !== $expectedChange) {
            throw new IdempotencyConflictException('Idempotency key/reference đã dùng cho một biến động tồn kho khác (số lượng không khớp).');
        }
    }

    private function assertReason(?string $reason, string $operation): void
    {
        if (in_array($operation, ['export', 'damage', 'adjustment', 'transfer'], true) && trim((string) $reason) === '') {
            throw new InvalidArgumentException('Thao tác tồn kho này bắt buộc có lý do (reason).');
        }
    }

    private function assertVariantUsable(int $variantId): void
    {
        $variant = ProductVariant::withTrashed()->find($variantId);
        if (! $variant || $variant->trashed()) {
            throw new DomainException("Biến thể #{$variantId} không tồn tại hoặc đã bị xóa.");
        }
    }

    private function assertWarehouseUsable(int $warehouseId, bool $mustBeActive): void
    {
        $warehouse = Warehouse::find($warehouseId);
        if (! $warehouse) {
            throw new DomainException("Kho #{$warehouseId} không tồn tại.");
        }
        if ($mustBeActive && $warehouse->status !== 'active') {
            throw new DomainException("Kho {$warehouse->code} đang không hoạt động (status={$warehouse->status}), không thể nhập/chuyển hàng vào.");
        }
    }

    private function available(Inventory $inventory): int
    {
        return $inventory->quantity_on_hand - $inventory->quantity_reserved;
    }

    private function assertPositive(int $quantity): void
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Số lượng tồn kho phải lớn hơn 0.');
        }
    }

    private function lock(int $variantId, int $warehouseId): Inventory
    {
        $inventory = Inventory::query()
            ->where('product_variant_id', $variantId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->first();

        if (! $inventory) {
            throw new DomainException("Chưa có dòng tồn kho cho biến thể #{$variantId} tại kho #{$warehouseId}.");
        }

        return $inventory;
    }

    private function lockOrCreate(int $variantId, int $warehouseId): Inventory
    {
        Inventory::firstOrCreate(
            ['product_variant_id' => $variantId, 'warehouse_id' => $warehouseId],
            ['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'reorder_point' => 0]
        );

        return $this->lock($variantId, $warehouseId);
    }

    private function log(Inventory $inventory, string $type, int $change, int $before, int $after, ?string $referenceType, ?int $referenceId, ?int $userId, ?string $reason): InventoryTransaction
    {
        return InventoryTransaction::create([
            'product_variant_id' => $inventory->product_variant_id,
            'warehouse_id' => $inventory->warehouse_id,
            'transaction_type' => $type,
            'quantity_change' => $change,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'reason' => $reason,
            'created_by' => $userId,
        ]);
    }
}
