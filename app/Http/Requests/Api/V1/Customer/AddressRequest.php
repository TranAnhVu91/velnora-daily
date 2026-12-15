<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddressRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('phone')) {
            $merge['phone'] = RegisterRequest::normalizePhone($this->input('phone'));
        }
        // Alias từ storefront cũ: detail/note không có cột riêng; detail -> address_line.
        if (! $this->filled('address_line') && $this->filled('detail')) {
            $merge['address_line'] = $this->input('detail');
        }
        foreach (['label', 'recipient_name', 'province', 'district', 'ward', 'address_line', 'postal_code'] as $field) {
            $value = $merge[$field] ?? $this->input($field);
            if (is_string($value)) {
                $merge[$field] = trim($value) ?: null;
            }
        }
        if (is_string($this->input('country_code'))) {
            $merge['country_code'] = strtoupper(trim($this->input('country_code')));
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'label' => ['sometimes', 'nullable', 'string', 'max:64'],
            'recipient_name' => [$required, 'string', 'min:2', 'max:255'],
            'phone' => [$required, 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/'],
            'province' => [$required, 'string', 'max:100'],
            'district' => ['sometimes', 'nullable', 'string', 'max:100'],
            'ward' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address_line' => [$required, 'string', 'max:255'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'country_code' => ['sometimes', 'string', 'size:2', Rule::in(['VN'])],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Vui lòng nhập họ tên người nhận.',
            'recipient_name.min' => 'Họ tên người nhận cần ít nhất 2 ký tự.',
            'phone.required' => 'Vui lòng nhập số điện thoại người nhận.',
            'phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'province.required' => 'Vui lòng nhập tỉnh / thành phố.',
            'address_line.required' => 'Vui lòng nhập địa chỉ chi tiết.',
            'country_code.in' => 'Hiện chỉ hỗ trợ địa chỉ tại Việt Nam (VN).',
        ];
    }
}
