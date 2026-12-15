<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Models\Coupon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Mã giảm giá theo schema coupons: percentage / fixed_amount / free_shipping.
 * used_count không bao giờ nhận từ client (chỉ tăng khi đặt đơn thật).
 */
class CouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
        if ($this->input('discount_type') === 'fixed') {
            $this->merge(['discount_type' => 'fixed_amount']);
        }
        if ($this->input('discount_type') === 'free_shipping') {
            $this->merge(['discount_value' => 0]);
        }
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $req = $creating ? 'required' : 'sometimes';
        $id = $this->route('coupon');
        $id = is_numeric($id) ? (int) $id : null;

        return [
            'code' => [$req, 'string', 'min:3', 'max:64', 'regex:/^[A-Z0-9]+(?:[-_][A-Z0-9]+)*$/',
                Rule::unique('coupons', 'code')->ignore($id)],
            'name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'discount_type' => [$req, 'string', Rule::in(['percentage', 'fixed_amount', 'free_shipping'])],
            'discount_value' => [$req, 'numeric', 'min:0', 'max:999999999999'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'usage_limit_per_user' => ['nullable', 'integer', 'min:1', 'max:100000000'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive'])],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $type = $this->input('discount_type');
            $value = $this->input('discount_value');
            if ($type === 'percentage' && $value !== null && ((float) $value <= 0 || (float) $value > 100)) {
                $validator->errors()->add('discount_value', 'Phần trăm giảm phải lớn hơn 0 và tối đa 100%.');
            }
            if ($type === 'fixed_amount' && $value !== null && (float) $value <= 0) {
                $validator->errors()->add('discount_value', 'Số tiền giảm phải lớn hơn 0.');
            }
            $starts = $this->input('starts_at');
            $expires = $this->input('expires_at');
            if ($starts && $expires && strtotime($expires) <= strtotime($starts)) {
                $validator->errors()->add('expires_at', 'Thời hạn kết thúc phải sau thời gian bắt đầu.');
            }
            $limit = $this->input('usage_limit');
            $perUser = $this->input('usage_limit_per_user');
            if ($limit !== null && $limit !== '' && $perUser !== null && $perUser !== ''
                && (int) $perUser > (int) $limit) {
                $validator->errors()->add('usage_limit_per_user', 'Giới hạn mỗi khách không được vượt tổng lượt dùng.');
            }
            // Không hạ tổng lượt xuống dưới số đã dùng thật.
            $id = $this->route('coupon');
            if (is_numeric($id) && $limit !== null && $limit !== '') {
                $used = (int) Coupon::withTrashed()->whereKey((int) $id)->value('used_count');
                if ((int) $limit < $used) {
                    $validator->errors()->add('usage_limit', "Mã đã được dùng {$used} lượt; tổng lượt không được thấp hơn.");
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Mã giảm giá chỉ gồm chữ in hoa, số, dấu gạch ngang/gạch dưới.',
            'code.unique' => 'Mã giảm giá đã tồn tại.',
            'discount_type.in' => 'Loại giảm giá không hợp lệ.',
        ];
    }
}
