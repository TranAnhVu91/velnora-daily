<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Tạo nhân viên: mật khẩu tạm do người tạo nhập, hoặc bỏ trống +
 * send_reset để hệ thống gửi liên kết đặt lại mật khẩu (không hiện token).
 * Email/phone duy nhất toàn bộ users kể cả soft-deleted.
 */
class StoreStaffRequest extends FormRequest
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
        if ($this->has('name') && is_string($this->input('name'))) {
            $merge['name'] = trim($this->input('name'));
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/',
                Rule::unique('users', 'phone')],
            'password' => ['sometimes', 'nullable', 'string', 'max:255', 'confirmed',
                Password::min(8)->letters()->numbers()],
            'password_confirmation' => ['sometimes', 'nullable', 'string'],
            'send_reset' => ['sometimes', 'boolean'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email này đã được sử dụng bởi tài khoản khác.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng bởi tài khoản khác.',
            'phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa khớp.',
            'password.min' => 'Mật khẩu tạm cần ít nhất 8 ký tự, gồm cả chữ và số.',
            'role_ids.required' => 'Hãy chọn ít nhất một vai trò cho nhân viên.',
        ];
    }
}
