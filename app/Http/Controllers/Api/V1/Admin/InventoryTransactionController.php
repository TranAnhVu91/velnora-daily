<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\InventoryTransactionIndexRequest;
use App\Http\Resources\Api\V1\InventoryTransactionResource;
use App\Models\Inventory;
use App\Services\Api\AdminInventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Lịch sử sổ cái: chỉ đọc, không có route sửa/xóa (bất biến). */
class InventoryTransactionController extends Controller
{
    public function __construct(private AdminInventoryService $inventoryApi) {}

    public function index(InventoryTransactionIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $paginator = $this->inventoryApi->transactions($request->filters());

        return ApiResponse::success(
            InventoryTransactionResource::collection($paginator),
            'Lấy lịch sử biến động tồn kho thành công.'
        );
    }

    public function show(Request $request, int $transaction): JsonResponse
    {
        Gate::authorize('viewAny', Inventory::class);
        $model = $this->inventoryApi->transactionDetail($transaction);

        return ApiResponse::success(
            (new InventoryTransactionResource($model))->resolve($request),
            'Lấy chi tiết biến động tồn kho thành công.'
        );
    }
}
