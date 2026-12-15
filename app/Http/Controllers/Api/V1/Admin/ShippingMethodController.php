<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\ShippingMethodRequest;
use App\Http\Resources\Api\V1\ShippingMethodResource;
use App\Models\ShippingMethod;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Phương thức giao hàng + phí/ngưỡng miễn phí (dự kiến, chờ thương hiệu
 * chốt và chưa tích hợp đơn vị vận chuyển thật). Xóa hẳn chỉ khi chưa có
 * đơn/vận đơn nào dùng; còn lại tắt is_active.
 */
class ShippingMethodController extends Controller
{
    use AuditsAdminActions;

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', ShippingMethod::class);

        $methods = ShippingMethod::query()
            ->withCount(['orders', 'shipments'])
            ->orderBy('sort_order')->orderBy('name')->get();

        return ApiResponse::success(
            ShippingMethodResource::collection($methods),
            'Lấy danh sách phương thức giao hàng thành công.'
        );
    }

    public function store(ShippingMethodRequest $request): JsonResponse
    {
        Gate::authorize('create', ShippingMethod::class);
        $data = $request->validated();
        $method = ShippingMethod::create($data + ['is_active' => $data['is_active'] ?? true]);
        $this->audit($request, 'shipping_methods.created', $method, null, $method->only(array_keys($data)));

        return ApiResponse::success(
            (new ShippingMethodResource($this->find($method->id)))->resolve(),
            'Đã tạo phương thức giao hàng.',
            201
        );
    }

    public function show(int $shippingMethod): JsonResponse
    {
        $method = $this->find($shippingMethod);
        Gate::authorize('view', $method);

        return ApiResponse::success(
            (new ShippingMethodResource($method))->resolve(),
            'Lấy chi tiết phương thức giao hàng thành công.'
        );
    }

    public function update(ShippingMethodRequest $request, int $shippingMethod): JsonResponse
    {
        $method = $this->find($shippingMethod);
        Gate::authorize('update', $method);
        $data = $request->validated();
        $old = $method->only(array_keys($data));
        $method->fill($data)->save();
        $this->audit($request, 'shipping_methods.updated', $method, $old, $method->only(array_keys($data)));

        return ApiResponse::success(
            (new ShippingMethodResource($this->find($shippingMethod)))->resolve(),
            'Đã cập nhật phương thức giao hàng.'
        );
    }

    public function destroy(Request $request, int $shippingMethod): JsonResponse
    {
        $method = $this->find($shippingMethod);
        Gate::authorize('delete', $method);

        $used = $method->orders_count + $method->shipments_count;
        if ($used > 0) {
            throw ValidationException::withMessages([
                'id' => ["Không thể xóa phương thức đang gắn với {$method->orders_count} đơn và {$method->shipments_count} vận đơn. Hãy tắt trạng thái hoạt động thay vì xóa."],
            ]);
        }

        $this->audit($request, 'shipping_methods.deleted', $method, $method->only(['id', 'code', 'name']), null);
        $method->delete();

        return ApiResponse::success(null, 'Đã xóa phương thức giao hàng.');
    }

    private function find(int $id): ShippingMethod
    {
        return ShippingMethod::query()->withCount(['orders', 'shipments'])->findOrFail($id);
    }
}
