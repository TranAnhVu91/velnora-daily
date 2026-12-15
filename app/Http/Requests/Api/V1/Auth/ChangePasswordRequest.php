<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Chấp nhận cả new_password lẫn password cho mật khẩu mới.
        if (! $this->filled('new_password') && $this->filled('password')) {
            $this->merge(['new_password' => $this->input('password')]);
        }
        if (! $this->filled('new_password_confirmation') && $this->filled('password_confirmation')) {
            $this->merge(['new_password_confirmation' => $this->input('password_confirmation')]);
        }
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:255'],
            'new_password' => ['required', 'string', 'max:255', 'confirmed', 'different:current_password', Password::min(8)->letters()->numbers()],
            'new_password_confirmation' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
            'new_password.required' => 'Vui lòng nhập mật khẩu mới.',
            'new_password.confirmed' => 'Mật khẩu xác nhận chưa khớp.',
            'new_password.different' => 'Mật khẩu mới cần khác mật khẩu hiện tại.',
            'new_password.min' => 'Mật khẩu mới cần ít nhất 8 ký tự, gồm cả chữ và số.',
            'new_password_confirmation.required' => 'Vui lòng xác nhận mật khẩu mới.',
        ];
    }
}
