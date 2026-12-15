<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminCouponIndexRequest;
use App\Http\Requests\Api\V1\Admin\CouponRequest;
use App\Http\Resources\Api\V1\CouponResource;
use App\Models\Coupon;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Quản trị mã giảm giá (coupons.manage). used_count chỉ thay đổi qua đặt
 * đơn/hủy đơn thật; mã đã có lượt dùng không xóa được (tắt trạng thái).
 */
class CouponController extends Controller
{
    use AuditsAdminActions;

    public function index(AdminCouponIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Coupon::class);
        $data = $request->validated();

        $query = Coupon::query()->withCount('usages');
        if (($data['trashed'] ?? null) === 'only') {
            $query->onlyTrashed();
        } elseif (($data['trashed'] ?? null) === 'with') {
            $query->withTrashed();
        }
        if (! empty($data['keyword'])) {
            $keyword = '%'.addcslashes(trim($data['keyword']), '%_\\').'%';
            $query->where(fn ($q) => $q->where('code', 'like', $keyword)
                ->orWhere('name', 'like', $keyword));
        }
        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }
        if (! empty($data['discount_type'])) {
            $query->where('discount_type', $data['discount_type'] === 'fixed' ? 'fixed_amount' : $data['discount_type']);
        }

        match ($data['sort'] ?? 'newest') {
            'oldest' => $query->oldest('id'),
            'code_asc' => $query->orderBy('code'),
            'expires_asc' => $query->orderByRaw('expires_at IS NULL, expires_at ASC'),
            'used_desc' => $query->orderByDesc('used_count')->latest('id'),
            default => $query->latest('id'),
        };

        return ApiResponse::success(
            CouponResource::collection($query->paginate($data['per_page'] ?? 20)),
            'Lấy danh sách mã giảm giá thành công.'
        );
    }

    public function store(CouponRequest $request): JsonResponse
    {
        Gate::authorize('create', Coupon::class);
        $data = $request->validated();
        $coupon = Coupon::create($data + ['status' => $data['status'] ?? 'active', 'used_count' => 0]);
        $this->audit($request, 'coupons.created', $coupon, null, $coupon->only(array_keys($data)));

        return ApiResponse::success(
            (new CouponResource($this->find($coupon->id)))->resolve(),
            'Đã tạo mã giảm giá.',
            201
        );
    }

    public function show(int $coupon): JsonResponse
    {
        $record = Coupon::query()->withCount('usages')
            ->with(['usages' => fn ($q) => $q->with('order:id,order_number')->latest('id')->limit(50)])
            ->findOrFail($coupon);
        Gate::authorize('view', $record);

        return ApiResponse::success(
            (new CouponResource($record))->resolve(),
            'Lấy chi tiết mã giảm giá thành công.'
        );
    }

    public function update(CouponRequest $request, int $coupon): JsonResponse
    {
        $record = $this->find($coupon);
        Gate::authorize('update', $record);
        $data = $request->validated();
        $old = $record->only(array_keys($data));
        $record->fill($data)->save();
        $this->audit($request, 'coupons.updated', $record, $old, $record->only(array_keys($data)));

        return ApiResponse::success(
            (new CouponResource($this->find($coupon)))->resolve(),
            'Đã cập nhật mã giảm giá.'
        );
    }

    public function destroy(Request $request, int $coupon): JsonResponse
    {
        $record = $this->find($coupon);
        Gate::authorize('delete', $record);

        if ($record->usages_count > 0 || $record->used_count > 0) {
            throw ValidationException::withMessages([
                'id' => ["Không thể xóa mã đã được dùng {$record->used_count} lượt. Hãy tắt trạng thái hoạt động thay vì xóa."],
            ]);
        }

        $this->audit($request, 'coupons.deleted', $record, $record->only(['id', 'code']), null);
        $record->delete();

        return ApiResponse::success(null, 'Đã xóa mã giảm giá.');
    }

    public function restore(Request $request, int $coupon): JsonResponse
    {
        $record = Coupon::onlyTrashed()->withCount('usages')->findOrFail($coupon);
        Gate::authorize('restore', $record);
        $record->restore();
        $this->audit($request, 'coupons.restored', $record, ['deleted' => true], ['deleted' => false]);

        return ApiResponse::success(
            (new CouponResource($this->find($coupon)))->resolve(),
            'Đã khôi phục mã giảm giá.'
        );
    }

    private function find(int $id): Coupon
    {
        return Coupon::query()->withCount('usages')->findOrFail($id);
    }
}
