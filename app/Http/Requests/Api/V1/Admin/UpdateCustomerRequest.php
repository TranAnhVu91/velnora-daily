<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Sửa thông tin liên hệ/hồ sơ khách hàng từ Admin.
 * Email/phone duy nhất trên toàn bộ users (kể cả soft-deleted, khớp unique
 * ở tầng DB); phone chuẩn hóa +84 -> 0 như đăng ký.
 */
class UpdateCustomerRequest extends FormRequest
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
        if ($this->has('email') && is_string($this->input('email'))) {
            $merge['email'] = mb_strtolower(trim($this->input('email')));
        }
        foreach (['name', 'first_name', 'last_name', 'gender'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $value = trim($this->input($field));
                $merge[$field] = $value === '' ? null : $value;
            }
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        $customerId = (int) $this->route('customer');

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($customerId)],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/',
                Rule::unique('users', 'phone')->ignore($customerId)],
            'first_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before:today'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(['female', 'male', 'other'])],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng bởi tài khoản khác.',
            'phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'date_of_birth.before' => 'Ngày sinh phải trước ngày hôm nay.',
        ];
    }
}
