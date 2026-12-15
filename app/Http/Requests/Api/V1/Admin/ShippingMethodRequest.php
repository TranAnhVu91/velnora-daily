<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Phương thức giao hàng: phí + ngưỡng miễn phí là cấu hình dự kiến. */
class ShippingMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtolower(trim($this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $creating = $this->isMethod('POST');
        $req = $creating ? 'required' : 'sometimes';
        $id = $this->route('shippingMethod');
        $id = is_numeric($id) ? (int) $id : null;

        return [
            'code' => [$req, 'string', 'max:64', 'regex:/^[a-z0-9]+(?:[-_][a-z0-9]+)*$/',
                Rule::unique('shipping_methods', 'code')->ignore($id)],
            'name' => [$req, 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'carrier' => ['nullable', 'string', 'max:64'],
            'base_fee' => [$req, 'numeric', 'min:0', 'max:999999999999'],
            'free_shipping_threshold' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'estimated_days_min' => ['nullable', 'integer', 'min:0', 'max:365'],
            'estimated_days_max' => ['nullable', 'integer', 'min:0', 'max:365'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $min = $this->input('estimated_days_min');
            $max = $this->input('estimated_days_max');
            if ($min !== null && $min !== '' && $max !== null && $max !== '' && (int) $max < (int) $min) {
                $validator->errors()->add('estimated_days_max', 'Số ngày giao tối đa phải lớn hơn hoặc bằng tối thiểu.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'code.regex' => 'Mã phương thức chỉ gồm chữ thường, số, dấu gạch ngang/gạch dưới.',
            'code.unique' => 'Mã phương thức giao hàng đã tồn tại.',
            'base_fee.min' => 'Phí giao hàng không được âm.',
        ];
    }
}
