<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\StoreWarehouseRequest;
use App\Http\Requests\Api\V1\Admin\UpdateWarehouseRequest;
use App\Http\Requests\Api\V1\Admin\WarehouseIndexRequest;
use App\Http\Resources\Api\V1\WarehouseResource;
use App\Models\Warehouse;
use App\Services\Api\AdminInventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class WarehouseController extends Controller
{
    public function __construct(private AdminInventoryService $inventoryApi) {}

    public function index(WarehouseIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Warehouse::class);
        $paginator = $this->inventoryApi->warehouses($request->filters());

        return ApiResponse::success(WarehouseResource::collection($paginator), 'Lấy danh sách kho hàng thành công.');
    }

    public function store(StoreWarehouseRequest $request): JsonResponse
    {
        Gate::authorize('create', Warehouse::class);
        $warehouse = $this->inventoryApi->createWarehouse($request->validated());

        return ApiResponse::success(
            (new WarehouseResource($warehouse))->resolve($request),
            'Tạo kho hàng thành công.', 201
        );
    }

    public function show(Request $request, int $warehouse): JsonResponse
    {
        $model = $this->inventoryApi->warehouseDetail($warehouse);
        Gate::authorize('view', $model);

        return ApiResponse::success(
            (new WarehouseResource($model))->resolve($request),
            'Lấy chi tiết kho hàng thành công.'
        );
    }

    public function update(UpdateWarehouseRequest $request, int $warehouse): JsonResponse
    {
        $model = Warehouse::findOrFail($warehouse);
        Gate::authorize('update', $model);
        $updated = $this->inventoryApi->updateWarehouse($model, $request->validated());

        return ApiResponse::success(
            (new WarehouseResource($updated))->resolve($request),
            'Cập nhật kho hàng thành công.'
        );
    }

    /** Xóa cứng chỉ khi kho trống và không phải kho mặc định (xem service). */
    public function destroy(int $warehouse): JsonResponse
    {
        $model = Warehouse::findOrFail($warehouse);
        Gate::authorize('delete', $model);
        $this->inventoryApi->deleteWarehouse($model);

        return ApiResponse::success(null, 'Đã xóa kho hàng.');
    }

    /** Kích hoạt lại kho inactive (schema không có soft delete cho kho). */
    public function restore(Request $request, int $warehouse): JsonResponse
    {
        $model = Warehouse::findOrFail($warehouse);
        Gate::authorize('restore', $model);
        $restored = $this->inventoryApi->restoreWarehouse($model);

        return ApiResponse::success(
            (new WarehouseResource($restored))->resolve($request),
            'Đã khôi phục kho hàng (status=active).'
        );
    }
}
