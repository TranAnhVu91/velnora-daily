<?php

namespace App\Http\Requests\Api\V1\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim(preg_replace('/\s+/u', ' ', $this->input('name'))) : $this->input('name'),
            'email' => is_string($this->input('email')) ? strtolower(trim($this->input('email'))) : $this->input('email'),
            'phone' => self::normalizePhone($this->input('phone')),
        ]);
    }

    /** Chuẩn hoá SĐT Việt Nam: bỏ khoảng trắng/dấu chấm, +84 -> 0. */
    public static function normalizePhone(mixed $phone): mixed
    {
        if (! is_string($phone)) {
            return $phone;
        }
        $phone = preg_replace('/[\s.\-()]/', '', trim($phone));
        if (str_starts_with($phone, '+84')) {
            $phone = '0'.substr($phone, 3);
        } elseif (str_starts_with($phone, '84') && strlen($phone) === 11) {
            $phone = '0'.substr($phone, 2);
        }

        return $phone;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:255'],
            // unique ở tầng DB gồm cả bản ghi soft-deleted: email/phone của tài
            // khoản đã xoá mềm vẫn không đăng ký lại được (tránh chiếm danh tính).
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/', Rule::unique('users', 'phone')],
            'password' => ['required', 'string', 'max:255', 'confirmed', Password::min(8)->letters()->numbers()],
            'password_confirmation' => ['required', 'string'],
            'terms' => ['required', 'accepted'],
            'device_name' => ['nullable', 'string', 'max:100'],
            'guest_token' => ['nullable', 'string', 'max:255'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.min' => 'Họ tên cần ít nhất 2 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email chưa đúng định dạng.',
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'password.required' => 'Vui lòng nhập mật khẩu.',
            'password.confirmed' => 'Mật khẩu xác nhận chưa khớp.',
            'password.min' => 'Mật khẩu cần ít nhất 8 ký tự, gồm cả chữ và số.',
            'password_confirmation.required' => 'Vui lòng xác nhận mật khẩu.',
            'terms.required' => 'Vui lòng đồng ý với Điều khoản sử dụng.',
            'terms.accepted' => 'Vui lòng đồng ý với Điều khoản sử dụng.',
        ];
    }
}
