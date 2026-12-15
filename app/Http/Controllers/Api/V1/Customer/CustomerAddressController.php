<?php

namespace App\Http\Controllers\Api\V1\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Customer\AddressRequest;
use App\Http\Resources\Api\V1\CustomerAddressResource;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Sổ địa chỉ của chính khách. Quy tắc mặc định:
 * - Tối đa 1 địa chỉ mặc định (transaction + khoá dòng user để serialize).
 * - Địa chỉ đầu tiên tự thành mặc định; tạo/sửa với is_default=true sẽ
 *   gỡ mặc định của các địa chỉ còn lại.
 * - Xoá địa chỉ mặc định: địa chỉ còn lại MỚI NHẤT (id lớn nhất) tự thành
 *   mặc định; không còn địa chỉ nào thì không có mặc định.
 * - Địa chỉ của khách khác: 404 (chống IDOR, không lộ tồn tại).
 */
class CustomerAddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()
            ->orderByDesc('is_default')->latest('id')->get();

        return ApiResponse::success(
            CustomerAddressResource::collection($addresses)->resolve($request),
            'Lấy sổ địa chỉ thành công.'
        );
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $address = DB::transaction(function () use ($user, $data) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $isFirst = ! $user->addresses()->exists();
            $makeDefault = $isFirst || ! empty($data['is_default']);
            if ($makeDefault) {
                $user->addresses()->update(['is_default' => false]);
            }

            return $user->addresses()->create(array_merge(
                ['country_code' => 'VN'],
                $data,
                ['is_default' => $makeDefault]
            ));
        });

        return ApiResponse::success(
            (new CustomerAddressResource($address))->resolve($request),
            'Đã thêm địa chỉ giao hàng.',
            201
        );
    }

    public function show(Request $request, int $address): JsonResponse
    {
        return ApiResponse::success(
            (new CustomerAddressResource($this->ownAddress($request, $address)))->resolve($request),
            'Lấy địa chỉ thành công.'
        );
    }

    public function update(AddressRequest $request, int $address): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        $updated = DB::transaction(function () use ($user, $address, $data) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $record = $user->addresses()->lockForUpdate()->findOrFail($address);
            if (! empty($data['is_default'])) {
                $user->addresses()->whereKeyNot($record->id)->update(['is_default' => false]);
                $data['is_default'] = true;
            } elseif (array_key_exists('is_default', $data) && $data['is_default'] === false && $record->is_default) {
                // Không cho tự gỡ mặc định duy nhất qua update: dùng endpoint
                // default của địa chỉ khác hoặc xoá địa chỉ này.
                unset($data['is_default']);
            }
            $record->fill($data)->save();

            return $record->fresh();
        });

        return ApiResponse::success(
            (new CustomerAddressResource($updated))->resolve($request),
            'Đã cập nhật địa chỉ giao hàng.'
        );
    }

    public function destroy(Request $request, int $address): JsonResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($user, $address) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $record = $user->addresses()->lockForUpdate()->findOrFail($address);
            $wasDefault = (bool) $record->is_default;
            $record->delete(); // soft delete

            if ($wasDefault) {
                $next = $user->addresses()->latest('id')->lockForUpdate()->first();
                $next?->update(['is_default' => true]);
            }
        });

        return ApiResponse::success(null, 'Đã xoá địa chỉ giao hàng.');
    }

    public function setDefault(Request $request, int $address): JsonResponse
    {
        $user = $request->user();

        $record = DB::transaction(function () use ($user, $address) {
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            $record = $user->addresses()->lockForUpdate()->findOrFail($address);
            $user->addresses()->whereKeyNot($record->id)->update(['is_default' => false]);
            $record->update(['is_default' => true]);

            return $record->fresh();
        });

        return ApiResponse::success(
            (new CustomerAddressResource($record))->resolve($request),
            'Đã đặt làm địa chỉ mặc định.'
        );
    }

    private function ownAddress(Request $request, int $id): CustomerAddress
    {
        return $request->user()->addresses()->findOrFail($id);
    }
}
