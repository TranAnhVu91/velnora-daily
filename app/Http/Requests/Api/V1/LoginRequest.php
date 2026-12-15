<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * Đăng nhập bằng email HOẶC số điện thoại.
 * - Field mới: `login` (email hoặc phone).
 * - Tương thích ngược: `email` cũ; nếu giá trị là số điện thoại hợp lệ
 *   cũng được chấp nhận như đăng nhập bằng phone.
 */
class LoginRequest extends FormRequest
{
    private string $identifierField = 'login';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $identifier = $this->input('login');
        $this->identifierField = 'login';
        if (! is_string($identifier) || trim($identifier) === '') {
            $identifier = $this->input('email');
            $this->identifierField = 'email';
        }
        if (is_string($identifier)) {
            $identifier = trim($identifier);
            $identifier = str_contains($identifier, '@')
                ? strtolower($identifier)
                : RegisterRequest::normalizePhone($identifier);
        }
        $this->merge(['login' => $identifier]);
    }

    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['nullable', 'boolean'],
            'device_name' => ['nullable', 'string', 'max:100'],
            // Guest token (nếu có) để gộp giỏ guest vào tài khoản ngay khi đăng nhập.
            'guest_token' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $login = (string) $this->input('login');
            if ($login === '') {
                return;
            }
            $isEmail = filter_var($login, FILTER_VALIDATE_EMAIL) !== false;
            $isPhone = (bool) preg_match('/^0(3|5|7|8|9)\d{8}$/', $login);
            if (! $isEmail && ! $isPhone) {
                // Giữ errors.email cho client cũ chỉ gửi field email.
                $validator->errors()->add(
                    $this->identifierField,
                    'Vui lòng nhập email hợp lệ hoặc số điện thoại gồm 10 chữ số.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'login.required' => 'Vui lòng nhập email hoặc số điện thoại.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
        ];
    }
}
