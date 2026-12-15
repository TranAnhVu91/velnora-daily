<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Hồ sơ cá nhân nhân sự: sửa tên/số điện thoại của chính mình. */
class UpdateAdminProfileRequest extends FormRequest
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
        if ($this->has('name') && is_string($this->input('name'))) {
            $merge['name'] = trim($this->input('name'));
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/',
                Rule::unique('users', 'phone')->ignore($this->user()?->id)],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.unique' => 'Số điện thoại này đã được sử dụng bởi tài khoản khác.',
            'phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
        ];
    }
}
