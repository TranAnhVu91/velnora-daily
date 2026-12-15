<?php

namespace App\Services\Api;

use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Warehouse;
use App\Services\InventoryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Truy vấn tồn kho cho Admin API + CRUD kho + đối soát sổ cái.
 * Mọi thay đổi SỐ LƯỢNG tồn đều qua App\Services\InventoryService
 * (service này không tự sửa quantity_*), trừ reorder_point cũng ủy
 * quyền cho InventoryService::updateReorderPoint.
 */
class AdminInventoryService
{
    public const INVENTORY_SORTS = [
        'available_asc', 'available_desc', 'on_hand_asc', 'on_hand_desc',
        'reserved_asc', 'reserved_desc', 'sku_asc', 'sku_desc',
        'product_name_asc', 'product_name_desc', 'newest', 'oldest',
    ];

    public function __construct(private InventoryService $inventory) {}

    // ---------- Danh sách / chi tiết tồn ----------

    public function list(array $filters, bool $alertsOnly = false): LengthAwarePaginator
    {
        $query = Inventory::query()
            ->select('inventory.*')
            ->join('product_variants as pv', 'pv.id', '=', 'inventory.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->with($this->inventoryRelations());

        $this->applyInventoryFilters($query, $filters, $alertsOnly);
        $this->applyInventorySort($query, $filters['sort'] ?? 'sku_asc');

        return $query->paginate($filters['per_page'] ?? 20, ['*'], 'page', $filters['page'] ?? 1);
    }

    public function detail(int $id): Inventory
    {
        return Inventory::query()->with($this->inventoryRelations())->findOrFail($id);
    }

    public function detailByVariantWarehouse(int $variantId, int $warehouseId): Inventory
    {
        return Inventory::query()->with($this->inventoryRelations())
            ->where('product_variant_id', $variantId)
            ->where('warehouse_id', $warehouseId)
            ->firstOrFail();
    }

    /** Tồn của một biến thể trên mọi kho + tổng. */
    public function byVariant(int $variantId): array
    {
        $variant = ProductVariant::withTrashed()->with(['color', 'size', 'product' => fn ($q) => $q->withTrashed()->with('brand')])
            ->findOrFail($variantId);
        $rows = Inventory::query()->with($this->inventoryRelations())
            ->where('product_variant_id', $variantId)
            ->orderBy('warehouse_id')->get();

        return ['variant' => $variant, 'rows' => $rows, 'totals' => $this->totals($rows)];
    }

    /** Tồn của một sản phẩm: tổng + từng biến thể (phân trang theo biến thể). */
    public function byProduct(int $productId, int $perPage, int $page): array
    {
        $product = Product::withTrashed()->with('brand')->findOrFail($productId);
        $variants = ProductVariant::withTrashed()
            ->where('product_id', $productId)
            ->with(['color', 'size', 'inventory' => fn ($q) => $q->with('warehouse')->orderBy('warehouse_id')])
            ->orderBy('id')
            ->paginate($perPage, ['*'], 'page', $page);
        $allRows = Inventory::query()
            ->join('product_variants as pv', 'pv.id', '=', 'inventory.product_variant_id')
            ->where('pv.product_id', $productId)
            ->select('inventory.*')->get();

        return ['product' => $product, 'variants' => $variants, 'totals' => $this->totals($allRows)];
    }

    /** Tổng quan dashboard tồn (lọc theo kho nếu có). */
    public function dashboard(array $filters): array
    {
        $query = Inventory::query()
            ->join('product_variants as pv', 'pv.id', '=', 'inventory.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('inventory.warehouse_id', $filters['warehouse_id']));

        $agg = (clone $query)->selectRaw(
            'COUNT(*) as rows_count, COUNT(DISTINCT inventory.product_variant_id) as skus_count, '
            .'COUNT(DISTINCT pv.sku) as sku_codes_count, COUNT(DISTINCT p.id) as products_count, '
            .'COALESCE(SUM(inventory.quantity_on_hand),0) as total_on_hand, '
            .'COALESCE(SUM(inventory.quantity_reserved),0) as total_reserved, '
            .'COALESCE(SUM(inventory.quantity_available),0) as total_available, '
            .'SUM(CASE WHEN inventory.quantity_available <= 0 THEN 1 ELSE 0 END) as out_of_stock_count, '
            .'SUM(CASE WHEN inventory.quantity_available > 0 AND inventory.reorder_point > 0 '
            .'AND inventory.quantity_available <= inventory.reorder_point THEN 1 ELSE 0 END) as low_stock_count, '
            .'SUM(CASE WHEN inventory.quantity_available > 0 AND (inventory.reorder_point = 0 '
            .'OR inventory.quantity_available > inventory.reorder_point) THEN 1 ELSE 0 END) as in_stock_count'
        )->first();

        return [
            'warehouse_id' => ! empty($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null,
            'total_inventory_rows' => (int) $agg->rows_count,
            'total_skus' => (int) $agg->skus_count,
            'total_sku_codes' => (int) $agg->sku_codes_count,
            'total_products' => (int) $agg->products_count,
            'total_warehouses' => Warehouse::count(),
            'active_warehouses' => Warehouse::where('status', 'active')->count(),
            'total_on_hand' => (int) $agg->total_on_hand,
            'total_reserved' => (int) $agg->total_reserved,
            'total_available' => (int) $agg->total_available,
            'out_of_stock_count' => (int) $agg->out_of_stock_count,
            'low_stock_count' => (int) $agg->low_stock_count,
            'in_stock_count' => (int) $agg->in_stock_count,
        ];
    }

    public function updateReorderPointByInventoryId(int $inventoryId, int $reorderPoint): Inventory
    {
        $row = Inventory::findOrFail($inventoryId);
        $this->inventory->updateReorderPoint($row->product_variant_id, $row->warehouse_id, $reorderPoint);

        return $this->detail($inventoryId);
    }

    public function updateReorderPoint(int $variantId, int $warehouseId, int $reorderPoint): Inventory
    {
        $row = $this->inventory->updateReorderPoint($variantId, $warehouseId, $reorderPoint);

        return $this->detail($row->id);
    }

    // ---------- Lịch sử sổ cái (chỉ đọc) ----------

    public function transactions(array $filters): LengthAwarePaginator
    {
        $query = InventoryTransaction::query()
            ->select('inventory_transactions.*')
            ->join('product_variants as pv', 'pv.id', '=', 'inventory_transactions.product_variant_id')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->with($this->transactionRelations());

        if (! empty($filters['product_variant_id'])) {
            $query->where('inventory_transactions.product_variant_id', $filters['product_variant_id']);
        }
        if (! empty($filters['product_id'])) {
            $query->where('pv.product_id', $filters['product_id']);
        }
        if (! empty($filters['warehouse_id'])) {
            $query->where('inventory_transactions.warehouse_id', $filters['warehouse_id']);
        }
        if (! empty($filters['transaction_type'])) {
            $query->where('inventory_transactions.transaction_type', $filters['transaction_type']);
        }
        if (! empty($filters['reference_type'])) {
            $query->where('inventory_transactions.reference_type', $filters['reference_type']);
        }
        if (! empty($filters['reference_id'])) {
            $query->where('inventory_transactions.reference_id', $filters['reference_id']);
        }
        if (! empty($filters['created_by'])) {
            $query->where('inventory_transactions.created_by', $filters['created_by']);
        }
        // Lọc theo đơn: reference_type = Order::class (quy ước OrderService).
        $orderId = $filters['order_id'] ?? null;
        if (! empty($filters['order_number'])) {
            $orderId = Order::query()->where('order_number', $filters['order_number'])->value('id') ?? 0;
        }
        if ($orderId !== null && $orderId !== '') {
            $query->where('inventory_transactions.reference_type', Order::class)
                ->where('inventory_transactions.reference_id', (int) $orderId);
        }
        if (! empty($filters['date_from'])) {
            $query->where('inventory_transactions.created_at', '>=', $this->dateBound($filters['date_from'], false));
        }
        if (! empty($filters['date_to'])) {
            $query->where('inventory_transactions.created_at', '<=', $this->dateBound($filters['date_to'], true));
        }
        if (! empty($filters['keyword'])) {
            $this->applyKeyword($query, $filters['keyword'], 'pv', 'p');
        }

        ($filters['sort'] ?? 'newest') === 'oldest'
            ? $query->orderBy('inventory_transactions.id')
            : $query->orderByDesc('inventory_transactions.id');

        return $query->paginate($filters['per_page'] ?? 20, ['*'], 'page', $filters['page'] ?? 1);
    }

    public function transactionDetail(int $id): InventoryTransaction
    {
        return InventoryTransaction::query()->with($this->transactionRelations())->findOrFail($id);
    }

    // ---------- Đối soát sổ cái vs tồn hiện tại (chỉ đọc) ----------

    /**
     * Kiểm tra mỗi dòng variant×warehouse: SUM(quantity_change) của sổ
     * cái phải bằng quantity_available hiện tại, chuỗi before/after
     * liên tục và after = before + change từng bút toán. Báo các dòng
     * lệch (balance_mismatch / chain_break / arithmetic_mismatch /
     * missing_ledger / missing_inventory_row). Không sửa dữ liệu.
     */
    public function reconcile(array $filters): array
    {
        $inventoryQuery = Inventory::query()
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']))
            ->when(! empty($filters['product_variant_id']), fn ($q) => $q->where('product_variant_id', $filters['product_variant_id']));
        $rows = $inventoryQuery->orderBy('product_variant_id')->orderBy('warehouse_id')->get()
            ->keyBy(fn ($r) => $r->product_variant_id.'-'.$r->warehouse_id);

        // Quét sổ cái theo thứ tự id, giữ trạng thái chuỗi theo từng khóa.
        $ledger = [];
        InventoryTransaction::query()
            ->when(! empty($filters['warehouse_id']), fn ($q) => $q->where('warehouse_id', $filters['warehouse_id']))
            ->when(! empty($filters['product_variant_id']), fn ($q) => $q->where('product_variant_id', $filters['product_variant_id']))
            ->orderBy('product_variant_id')->orderBy('warehouse_id')->orderBy('id')
            ->chunk(1000, function ($transactions) use (&$ledger) {
                foreach ($transactions as $tx) {
                    $key = $tx->product_variant_id.'-'.$tx->warehouse_id;
                    $state = $ledger[$key] ?? [
                        'product_variant_id' => $tx->product_variant_id, 'warehouse_id' => $tx->warehouse_id,
                        'ledger_available' => 0, 'transactions_count' => 0, 'issues' => [], 'last_after' => null,
                    ];
                    if ($state['last_after'] !== null && $tx->quantity_before !== $state['last_after']) {
                        $state['issues'][] = 'chain_break';
                    }
                    if ($tx->quantity_after !== $tx->quantity_before + $tx->quantity_change) {
                        $state['issues'][] = 'arithmetic_mismatch';
                    }
                    $state['ledger_available'] += $tx->quantity_change;
                    $state['transactions_count']++;
                    $state['last_after'] = $tx->quantity_after;
                    $ledger[$key] = $state;
                }
            });

        $skuByVariant = ProductVariant::withTrashed()->pluck('sku', 'id');
        $codeByWarehouse = Warehouse::pluck('code', 'id');

        $entries = [];
        foreach (array_unique(array_merge($rows->keys()->all(), array_keys($ledger))) as $key) {
            $row = $rows->get($key);
            $state = $ledger[$key] ?? null;
            $variantId = $row?->product_variant_id ?? $state['product_variant_id'];
            $warehouseId = $row?->warehouse_id ?? $state['warehouse_id'];
            $available = $row ? (int) $row->quantity_available : null;
            $ledgerAvailable = $state['ledger_available'] ?? 0;
            $issues = array_values(array_unique($state['issues'] ?? []));

            if (! $row) {
                $issues[] = 'missing_inventory_row';
            } elseif (! $state) {
                if ($available !== 0) {
                    $issues[] = 'missing_ledger';
                }
            } elseif ($ledgerAvailable !== $available) {
                $issues[] = 'balance_mismatch';
            }

            $entries[] = [
                'product_variant_id' => (int) $variantId,
                'sku' => $skuByVariant[$variantId] ?? null,
                'warehouse_id' => (int) $warehouseId,
                'warehouse_code' => $codeByWarehouse[$warehouseId] ?? null,
                'quantity_on_hand' => $row ? (int) $row->quantity_on_hand : null,
                'quantity_reserved' => $row ? (int) $row->quantity_reserved : null,
                'quantity_available' => $available,
                'ledger_available' => $ledgerAvailable,
                'difference' => $available === null ? null : $available - $ledgerAvailable,
                'transactions_count' => $state['transactions_count'] ?? 0,
                'is_consistent' => $issues === [],
                'issues' => $issues,
            ];
        }

        $onlyDiscrepancies = $filters['only_discrepancies'] ?? true;
        $discrepancies = array_values(array_filter($entries, fn ($e) => ! $e['is_consistent']));
        $visible = $onlyDiscrepancies ? $discrepancies : $entries;
        $perPage = $filters['per_page'] ?? 20;
        $page = $filters['page'] ?? 1;

        return [
            'summary' => [
                'warehouse_id' => ! empty($filters['warehouse_id']) ? (int) $filters['warehouse_id'] : null,
                'product_variant_id' => ! empty($filters['product_variant_id']) ? (int) $filters['product_variant_id'] : null,
                'checked_rows' => count($entries),
                'discrepancy_rows' => count($discrepancies),
                'is_consistent' => $discrepancies === [],
                'only_discrepancies' => (bool) $onlyDiscrepancies,
            ],
            'entries' => array_slice($visible, ($page - 1) * $perPage, $perPage),
            'meta' => [
                'current_page' => $page, 'per_page' => $perPage,
                'total' => count($visible),
                'last_page' => max(1, (int) ceil(count($visible) / $perPage)),
            ],
        ];
    }

    // ---------- Kho hàng ----------

    public function warehouses(array $filters): LengthAwarePaginator
    {
        $query = Warehouse::query()
            ->withCount(['inventory', 'inventoryTransactions'])
            ->withSum('inventory', 'quantity_on_hand')
            ->withSum('inventory', 'quantity_reserved')
            ->withSum('inventory', 'quantity_available');

        if (! empty($filters['keyword'])) {
            $like = '%'.$this->escapeLike(trim($filters['keyword'])).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('code', 'like', $like)->orWhere('province', 'like', $like));
        }
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (array_key_exists('is_default', $filters) && $filters['is_default'] !== null) {
            $query->where('is_default', filter_var($filters['is_default'], FILTER_VALIDATE_BOOLEAN));
        }
        match ($filters['sort'] ?? 'name_asc') {
            'name_desc' => $query->orderByDesc('name')->orderByDesc('id'),
            'code_asc' => $query->orderBy('code')->orderBy('id'),
            'code_desc' => $query->orderByDesc('code')->orderByDesc('id'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderBy('name')->orderBy('id'),
        };

        return $query->paginate($filters['per_page'] ?? 20, ['*'], 'page', $filters['page'] ?? 1);
    }

    public function warehouseDetail(int $id): Warehouse
    {
        return Warehouse::query()
            ->withCount(['inventory', 'inventoryTransactions'])
            ->withSum('inventory', 'quantity_on_hand')
            ->withSum('inventory', 'quantity_reserved')
            ->withSum('inventory', 'quantity_available')
            ->findOrFail($id);
    }

    public function createWarehouse(array $data): Warehouse
    {
        return DB::transaction(function () use ($data) {
            $data['status'] = $data['status'] ?? 'active';
            $data['is_default'] = filter_var($data['is_default'] ?? false, FILTER_VALIDATE_BOOLEAN);
            // Kho đầu tiên (active) tự làm mặc định nếu chưa có kho mặc định nào.
            if (! $data['is_default'] && $data['status'] === 'active'
                && ! Warehouse::where('is_default', true)->exists()) {
                $data['is_default'] = true;
            }
            $this->assertDefaultConsistent($data['status'], $data['is_default']);
            if ($data['is_default']) {
                Warehouse::query()->where('is_default', true)->update(['is_default' => false]);
            }
            $warehouse = Warehouse::create($data);

            return $this->warehouseDetail($warehouse->id);
        });
    }

    public function updateWarehouse(Warehouse $warehouse, array $data): Warehouse
    {
        return DB::transaction(function () use ($warehouse, $data) {
            $locked = Warehouse::query()->whereKey($warehouse->id)->lockForUpdate()->firstOrFail();
            $status = $data['status'] ?? $locked->status;
            $isDefault = array_key_exists('is_default', $data) && $data['is_default'] !== null
                ? filter_var($data['is_default'], FILTER_VALIDATE_BOOLEAN)
                : (bool) $locked->is_default;

            if ($locked->is_default && ! $isDefault
                && ! Warehouse::where('is_default', true)->whereKeyNot($locked->id)->exists()) {
                throw ValidationException::withMessages([
                    'is_default' => ['Không thể bỏ mặc định của kho mặc định duy nhất; hãy đặt một kho khác làm mặc định trước.'],
                ]);
            }
            $this->assertDefaultConsistent($status, $isDefault);
            if ($isDefault) {
                Warehouse::query()->where('is_default', true)->whereKeyNot($locked->id)
                    ->update(['is_default' => false]);
            }
            $data['is_default'] = $isDefault;
            $locked->fill($data)->save();

            return $this->warehouseDetail($locked->id);
        });
    }

    /**
     * Xóa cứng kho (schema không có soft delete). Chặn khi kho là mặc
     * định hoặc còn dòng tồn / bút toán sổ cái / shipment — các bản ghi
     * đó phải giữ để đối soát. Kho muốn ngừng dùng: đặt status=inactive
     * rồi POST restore để kích hoạt lại.
     */
    public function deleteWarehouse(Warehouse $warehouse): void
    {
        DB::transaction(function () use ($warehouse) {
            $locked = Warehouse::query()->whereKey($warehouse->id)->lockForUpdate()->firstOrFail();
            if ($locked->is_default) {
                throw ValidationException::withMessages([
                    'warehouse' => ['Không thể xóa kho mặc định; hãy đặt một kho khác làm mặc định trước.'],
                ]);
            }
            $inventoryRows = $locked->inventory()->count();
            $transactions = $locked->inventoryTransactions()->count();
            $shipments = $locked->shipments()->count();
            if ($inventoryRows > 0 || $transactions > 0 || $shipments > 0) {
                throw ValidationException::withMessages([
                    'warehouse' => ["Không thể xóa kho còn dữ liệu tồn kho (dòng tồn: {$inventoryRows}, bút toán sổ cái: {$transactions}, shipment: {$shipments}). Hãy đặt status=inactive nếu muốn ngừng sử dụng."],
                ]);
            }
            $locked->delete();
        });
    }

    /** Khôi phục kho inactive -> active (idempotent nếu đã active). */
    public function restoreWarehouse(Warehouse $warehouse): Warehouse
    {
        if ($warehouse->status !== 'active') {
            $warehouse->status = 'active';
            $warehouse->save();
        }

        return $this->warehouseDetail($warehouse->id);
    }

    // ---------- Nội bộ ----------

    private function assertDefaultConsistent(string $status, bool $isDefault): void
    {
        if ($isDefault && $status !== 'active') {
            throw ValidationException::withMessages([
                'is_default' => ['Kho mặc định phải ở trạng thái active.'],
            ]);
        }
    }

    private function inventoryRelations(): array
    {
        return [
            'variant' => fn ($q) => $q->withTrashed()->with([
                'color', 'size',
                'product' => fn ($p) => $p->withTrashed()->with(['brand', 'primaryImage']),
            ]),
            'warehouse',
        ];
    }

    private function transactionRelations(): array
    {
        return [
            'variant' => fn ($q) => $q->withTrashed()->with([
                'color', 'size',
                'product' => fn ($p) => $p->withTrashed(),
            ]),
            'warehouse',
            'creator:id,name',
        ];
    }

    private function totals(iterable $rows): array
    {
        $onHand = $reserved = $available = 0;
        foreach ($rows as $row) {
            $onHand += (int) $row->quantity_on_hand;
            $reserved += (int) $row->quantity_reserved;
            $available += (int) $row->quantity_available;
        }

        return [
            'quantity_on_hand' => $onHand,
            'quantity_reserved' => $reserved,
            'quantity_available' => $available,
        ];
    }

    private function applyInventoryFilters(Builder $query, array $f, bool $alertsOnly): void
    {
        if (! empty($f['warehouse_id'])) {
            $query->where('inventory.warehouse_id', $f['warehouse_id']);
        }
        if (! empty($f['product_id'])) {
            $query->where('pv.product_id', $f['product_id']);
        }
        if (! empty($f['product_variant_id'])) {
            $query->where('inventory.product_variant_id', $f['product_variant_id']);
        }
        if (! empty($f['brand_id'])) {
            $query->where('p.brand_id', $f['brand_id']);
        }
        if (! empty($f['category_id'])) {
            $query->whereExists(fn ($q) => $q->select(DB::raw(1))->from('product_categories as pc')
                ->whereColumn('pc.product_id', 'p.id')->where('pc.category_id', $f['category_id']));
        }
        if (! empty($f['color_id'])) {
            $query->where('pv.color_id', $f['color_id']);
        }
        if (! empty($f['size_id'])) {
            $query->where('pv.size_id', $f['size_id']);
        }
        if (! empty($f['sku'])) {
            $query->where('pv.sku', 'like', '%'.$this->escapeLike(trim($f['sku'])).'%');
        }
        if (! empty($f['keyword'])) {
            $this->applyKeyword($query, $f['keyword'], 'pv', 'p');
        }
        if (isset($f['min_available']) && $f['min_available'] !== null && $f['min_available'] !== '') {
            $query->where('inventory.quantity_available', '>=', (int) $f['min_available']);
        }
        if (isset($f['max_available']) && $f['max_available'] !== null && $f['max_available'] !== '') {
            $query->where('inventory.quantity_available', '<=', (int) $f['max_available']);
        }

        $status = $f['stock_status'] ?? null;
        if ($status === 'out_of_stock') {
            $query->where('inventory.quantity_available', '<=', 0);
        } elseif ($status === 'low_stock') {
            $query->where('inventory.quantity_available', '>', 0)
                ->where('inventory.reorder_point', '>', 0)
                ->whereColumn('inventory.quantity_available', '<=', 'inventory.reorder_point');
        } elseif ($status === 'in_stock') {
            $query->where('inventory.quantity_available', '>', 0)
                ->where(fn ($q) => $q->where('inventory.reorder_point', 0)
                    ->orWhereColumn('inventory.quantity_available', '>', 'inventory.reorder_point'));
        } elseif ($alertsOnly) {
            $query->where(fn ($q) => $q->where('inventory.quantity_available', '<=', 0)
                ->orWhere(fn ($w) => $w->where('inventory.quantity_available', '>', 0)
                    ->where('inventory.reorder_point', '>', 0)
                    ->whereColumn('inventory.quantity_available', '<=', 'inventory.reorder_point')));
        }
    }

    private function applyInventorySort(Builder $query, string $sort): void
    {
        // Whitelist cứng — không đưa input thẳng vào orderBy.
        match ($sort) {
            'available_asc' => $query->orderBy('inventory.quantity_available')->orderBy('inventory.id'),
            'available_desc' => $query->orderByDesc('inventory.quantity_available')->orderByDesc('inventory.id'),
            'on_hand_asc' => $query->orderBy('inventory.quantity_on_hand')->orderBy('inventory.id'),
            'on_hand_desc' => $query->orderByDesc('inventory.quantity_on_hand')->orderByDesc('inventory.id'),
            'reserved_asc' => $query->orderBy('inventory.quantity_reserved')->orderBy('inventory.id'),
            'reserved_desc' => $query->orderByDesc('inventory.quantity_reserved')->orderByDesc('inventory.id'),
            'sku_desc' => $query->orderByDesc('pv.sku')->orderByDesc('inventory.id'),
            'product_name_asc' => $query->orderBy('p.name')->orderBy('pv.sku')->orderBy('inventory.id'),
            'product_name_desc' => $query->orderByDesc('p.name')->orderByDesc('inventory.id'),
            'newest' => $query->orderByDesc('inventory.created_at')->orderByDesc('inventory.id'),
            'oldest' => $query->orderBy('inventory.created_at')->orderBy('inventory.id'),
            default => $query->orderBy('pv.sku')->orderBy('inventory.warehouse_id')->orderBy('inventory.id'),
        };
    }

    /** Tìm tiếng Việt có/không dấu: tên (collation) + slug ASCII + SKU/barcode. */
    private function applyKeyword(Builder $query, string $keyword, string $variantAlias, string $productAlias): void
    {
        $keyword = trim($keyword);
        $like = '%'.$this->escapeLike($keyword).'%';
        $slugKeyword = Str::slug($keyword);
        $slugLike = '%'.$this->escapeLike($slugKeyword).'%';
        $query->where(function (Builder $q) use ($like, $slugLike, $slugKeyword, $variantAlias, $productAlias) {
            $q->where("{$productAlias}.name", 'like', $like)
                ->when($slugKeyword !== '', fn ($w) => $w->orWhere("{$productAlias}.slug", 'like', $slugLike))
                ->orWhere("{$productAlias}.sku", 'like', $like)
                ->orWhere("{$variantAlias}.sku", 'like', $like)
                ->orWhere("{$variantAlias}.barcode", 'like', $like);
        });
    }

    private function dateBound(string $value, bool $end): string
    {
        // Chỉ có ngày (Y-m-d) thì date_to tính hết ngày đó.
        return strlen(trim($value)) === 10 ? trim($value).($end ? ' 23:59:59' : ' 00:00:00') : $value;
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }
}
