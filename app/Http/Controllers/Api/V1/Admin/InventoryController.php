<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Exceptions\IdempotencyConflictException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\InventoryIndexRequest;
use App\Http\Requests\Api\V1\Admin\InventorySummaryRequest;
use App\Http\Requests\Api\V1\Admin\StockAdjustmentRequest;
use App\Http\Requests\Api\V1\Admin\StockMovementRequest;
use App\Http\Requests\Api\V1\Admin\StockTransferRequest;
use App\Http\Requests\Api\V1\Admin\UpdateReorderPointRequest;
use App\Http\Resources\Api\V1\InventoryResource;
use App\Http\Resources\Api\V1\InventoryTransactionResource;
use App\Models\Inventory;
use App\Services\Api\AdminInventoryService;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/**
 * Admin Inventory API (/api/v1/admin/inventory...). Controller mỏng:
 * Policy -> Form Request validated() -> Service -> Resource.
 * Thay đổi số lượng chỉ qua InventoryService.
 */
class InventoryController extends Controller
{
    public function __construct(
        private AdminInventoryService $inventoryApi,
        private InventoryService $inventory,
    ) {}

    public function index(InventoryIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $paginator = $this->inventoryApi->list($request->filters());

        return ApiResponse::success(InventoryResource::collection($paginator), 'Lấy danh sách tồn kho thành công.');
    }

    /** Cảnh báo hết hàng / tồn thấp (lọc thêm như danh sách tồn). */
    public function alerts(InventoryIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $paginator = $this->inventoryApi->list($request->filters(), alertsOnly: true);

        return ApiResponse::success(InventoryResource::collection($paginator), 'Lấy cảnh báo tồn kho thành công.');
    }

    public function dashboard(InventorySummaryRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);

        return ApiResponse::success(
            $this->inventoryApi->dashboard($request->filters()),
            'Lấy tổng quan tồn kho thành công.'
        );
    }

    /** Đối soát sổ cái vs tồn hiện tại (chỉ đọc, inventory.manage). */
    public function reconcile(InventorySummaryRequest $request): JsonResponse
    {
        Gate::authorize('reconcile', Inventory::class);
        $result = $this->inventoryApi->reconcile($request->filters());

        return ApiResponse::success(
            ['summary' => $result['summary'], 'rows' => $result['entries']],
            $result['summary']['is_consistent']
                ? 'Sổ cái nhất quán với tồn kho hiện tại.'
                : 'Phát hiện lệch giữa sổ cái và tồn kho hiện tại.',
            200,
            $result['meta']
        );
    }

    public function show(Request $request, int $inventory): JsonResponse
    {
        $model = $this->inventoryApi->detail($inventory);
        Gate::authorize('view', $model);

        return ApiResponse::success(
            (new InventoryResource($model))->resolve($request),
            'Lấy chi tiết tồn kho thành công.'
        );
    }

    public function showByVariantWarehouse(Request $request, int $variant, int $warehouse): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $model = $this->inventoryApi->detailByVariantWarehouse($variant, $warehouse);

        return ApiResponse::success(
            (new InventoryResource($model))->resolve($request),
            'Lấy chi tiết tồn kho thành công.'
        );
    }

    public function byVariant(Request $request, int $variant): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $result = $this->inventoryApi->byVariant($variant);
        $v = $result['variant'];

        return ApiResponse::success([
            'variant' => [
                'id' => $v->id, 'product_id' => $v->product_id, 'sku' => $v->sku,
                'barcode' => $v->barcode, 'status' => $v->status,
                'color' => $v->color ? ['id' => $v->color->id, 'name' => $v->color->name, 'slug' => $v->color->slug] : null,
                'size' => $v->size ? ['id' => $v->size->id, 'name' => $v->size->name, 'code' => $v->size->code] : null,
                'product' => $v->product ? [
                    'id' => $v->product->id, 'name' => $v->product->name,
                    'slug' => $v->product->slug, 'sku' => $v->product->sku,
                    'brand' => $v->product->brand
                        ? ['id' => $v->product->brand->id, 'name' => $v->product->brand->name, 'slug' => $v->product->brand->slug]
                        : null,
                ] : null,
            ],
            'totals' => $result['totals'],
            'inventory' => InventoryResource::collection($result['rows'])->resolve($request),
        ], 'Lấy tồn kho theo biến thể thành công.');
    }

    public function byProduct(InventorySummaryRequest $request, int $product): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $filters = $request->filters();
        $result = $this->inventoryApi->byProduct($product, $filters['per_page'], $filters['page']);
        $p = $result['product'];
        $variants = $result['variants'];

        $variantRows = collect($variants->items())->map(function ($v) use ($request) {
            $rows = $v->inventory->map(fn ($row) => tap($row, fn ($r) => $r->setRelation('variant', $v)));

            return [
                'id' => $v->id, 'sku' => $v->sku, 'barcode' => $v->barcode, 'status' => $v->status,
                'color' => $v->color ? ['id' => $v->color->id, 'name' => $v->color->name, 'slug' => $v->color->slug] : null,
                'size' => $v->size ? ['id' => $v->size->id, 'name' => $v->size->name, 'code' => $v->size->code] : null,
                'totals' => [
                    'quantity_on_hand' => (int) $v->inventory->sum('quantity_on_hand'),
                    'quantity_reserved' => (int) $v->inventory->sum('quantity_reserved'),
                    'quantity_available' => (int) $v->inventory->sum('quantity_available'),
                ],
                'inventory' => InventoryResource::collection($rows)->resolve($request),
            ];
        })->all();

        return ApiResponse::success([
            'product' => [
                'id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'sku' => $p->sku,
                'status' => $p->status,
                'brand' => $p->brand ? ['id' => $p->brand->id, 'name' => $p->brand->name, 'slug' => $p->brand->slug] : null,
            ],
            'totals' => $result['totals'],
            'variants' => $variantRows,
        ], 'Lấy tồn kho theo sản phẩm thành công.', 200, [
            'current_page' => $variants->currentPage(), 'per_page' => $variants->perPage(),
            'total' => $variants->total(), 'last_page' => $variants->lastPage(),
            'from' => $variants->firstItem(), 'to' => $variants->lastItem(),
        ]);
    }

    public function import(StockMovementRequest $request): JsonResponse
    {
        return $this->movement($request, 'import', 'Nhập kho thành công.');
    }

    public function export(StockMovementRequest $request): JsonResponse
    {
        return $this->movement($request, 'export', 'Xuất kho thành công.');
    }

    public function damage(StockMovementRequest $request): JsonResponse
    {
        return $this->movement($request, 'damage', 'Ghi nhận hàng hỏng/hao hụt thành công.');
    }

    public function returnStock(StockMovementRequest $request): JsonResponse
    {
        return $this->movement($request, 'return', 'Nhập lại hàng hoàn trả thành công.');
    }

    public function adjustment(StockAdjustmentRequest $request): JsonResponse
    {
        Gate::authorize('adjust', Inventory::class);
        $data = $request->validated();

        try {
            $result = $this->inventory->recordAdjustment(
                (int) $data['product_variant_id'], (int) $data['warehouse_id'],
                isset($data['delta']) ? (int) $data['delta'] : null,
                isset($data['set_on_hand']) ? (int) $data['set_on_hand'] : null,
                $data['reference_type'] ?? null,
                isset($data['reference_id']) ? (int) $data['reference_id'] : null,
                $request->user()->id, $data['reason'] ?? null, $data['idempotency_key'] ?? null,
            );
        } catch (IdempotencyConflictException $e) {
            return $this->conflict($e);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->domainError($e);
        }

        return $this->movementResponse($request, $result, 'Điều chỉnh tồn kho thành công.');
    }

    public function transfer(StockTransferRequest $request): JsonResponse
    {
        Gate::authorize('transfer', Inventory::class);
        $data = $request->validated();

        try {
            $result = $this->inventory->transferStock(
                (int) $data['product_variant_id'],
                (int) $data['from_warehouse_id'], (int) $data['to_warehouse_id'],
                (int) $data['quantity'],
                $data['reference_type'] ?? null,
                isset($data['reference_id']) ? (int) $data['reference_id'] : null,
                $request->user()->id, $data['reason'] ?? null, $data['idempotency_key'] ?? null,
            );
        } catch (IdempotencyConflictException $e) {
            return $this->conflict($e);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->domainError($e);
        }

        $replay = $result['idempotent_replay'];

        return ApiResponse::success([
            'quantity' => (int) $data['quantity'],
            'source' => (new InventoryResource($this->inventoryApi->detail($result['source']->id)))->resolve($request),
            'destination' => (new InventoryResource($this->inventoryApi->detail($result['destination']->id)))->resolve($request),
            'transactions' => [
                'out' => (new InventoryTransactionResource($this->inventoryApi->transactionDetail($result['transactions']['out']->id)))->resolve($request),
                'in' => (new InventoryTransactionResource($this->inventoryApi->transactionDetail($result['transactions']['in']->id)))->resolve($request),
            ],
            'idempotent_replay' => $replay,
        ], $replay ? 'Chuyển kho đã được ghi nhận trước đó (idempotent replay).' : 'Chuyển kho thành công.',
            $replay ? 200 : 201, ['idempotent_replay' => $replay]);
    }

    public function updateReorderPoint(UpdateReorderPointRequest $request, int $inventory): JsonResponse
    {
        Gate::authorize('manage', Inventory::class);
        $model = $this->inventoryApi->updateReorderPointByInventoryId(
            $inventory, (int) $request->validated()['reorder_point']
        );

        return ApiResponse::success(
            (new InventoryResource($model))->resolve($request),
            'Cập nhật ngưỡng cảnh báo tồn thấp thành công.'
        );
    }

    public function updateReorderPointByVariantWarehouse(UpdateReorderPointRequest $request, int $variant, int $warehouse): JsonResponse
    {
        Gate::authorize('manage', Inventory::class);

        try {
            $model = $this->inventoryApi->updateReorderPoint(
                $variant, $warehouse, (int) $request->validated()['reorder_point']
            );
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->domainError($e);
        }

        return ApiResponse::success(
            (new InventoryResource($model))->resolve($request),
            'Cập nhật ngưỡng cảnh báo tồn thấp thành công.'
        );
    }

    private function movement(StockMovementRequest $request, string $operation, string $message): JsonResponse
    {
        Gate::authorize('manage', Inventory::class);
        $data = $request->validated();

        try {
            $result = $this->inventory->recordMovement(
                $operation,
                (int) $data['product_variant_id'], (int) $data['warehouse_id'],
                (int) $data['quantity'],
                $data['reference_type'] ?? null,
                isset($data['reference_id']) ? (int) $data['reference_id'] : null,
                $request->user()->id, $data['reason'] ?? null, $data['idempotency_key'] ?? null,
            );
        } catch (IdempotencyConflictException $e) {
            return $this->conflict($e);
        } catch (DomainException|InvalidArgumentException $e) {
            return $this->domainError($e);
        }

        return $this->movementResponse($request, $result, $message);
    }

    private function movementResponse(Request $request, array $result, string $message): JsonResponse
    {
        $replay = $result['idempotent_replay'];

        return ApiResponse::success([
            'inventory' => (new InventoryResource($this->inventoryApi->detail($result['inventory']->id)))->resolve($request),
            'transaction' => (new InventoryTransactionResource($this->inventoryApi->transactionDetail($result['transaction']->id)))->resolve($request),
            'idempotent_replay' => $replay,
        ], $replay ? 'Biến động tồn kho đã được ghi nhận trước đó (idempotent replay).' : $message,
            $replay ? 200 : 201, ['idempotent_replay' => $replay]);
    }

    private function domainError(DomainException|InvalidArgumentException $e): JsonResponse
    {
        return ApiResponse::error($e->getMessage(), 422, ['quantity' => [$e->getMessage()]]);
    }

    private function conflict(IdempotencyConflictException $e): JsonResponse
    {
        return ApiResponse::error($e->getMessage(), 409, ['idempotency_key' => [$e->getMessage()]]);
    }
}
