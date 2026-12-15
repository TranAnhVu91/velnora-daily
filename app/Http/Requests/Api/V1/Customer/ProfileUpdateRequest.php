<?php

namespace App\Http\Requests\Api\V1\Customer;

use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if (is_string($this->input('name'))) {
            $merge['name'] = trim(preg_replace('/\s+/u', ' ', $this->input('name')));
        }
        if ($this->has('phone')) {
            $merge['phone'] = RegisterRequest::normalizePhone($this->input('phone'));
        }
        foreach (['first_name', 'last_name', 'gender', 'avatar_path'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field)) ?: null;
            }
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:255'],
            // Phone duy nhất trừ chính mình (kể cả bản ghi soft-deleted khác).
            'phone' => ['sometimes', 'nullable', 'string', 'regex:/^0(3|5|7|8|9)\d{8}$/', Rule::unique('users', 'phone')->ignore($userId)],
            'first_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_of_birth' => ['sometimes', 'nullable', 'date', 'before_or_equal:today', 'after:1900-01-01'],
            'gender' => ['sometimes', 'nullable', 'string', Rule::in(['female', 'male', 'other'])],
            // Chỉ nhận đường dẫn tương đối nội bộ hoặc URL https; không nhận
            // javascript:/data: và không upload file ở module này.
            'avatar_path' => ['sometimes', 'nullable', 'string', 'max:255', 'regex:/^(https:\/\/[^\s]+|\/[^\s]*|assets\/[^\s]+)$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.min' => 'Họ tên cần ít nhất 2 ký tự.',
            'phone.regex' => 'Số điện thoại Việt Nam cần gồm 10 chữ số, bắt đầu bằng 03, 05, 07, 08 hoặc 09.',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'date_of_birth.date' => 'Ngày sinh không hợp lệ.',
            'date_of_birth.before_or_equal' => 'Ngày sinh không được ở tương lai.',
            'gender.in' => 'Giới tính không hợp lệ.',
            'avatar_path.regex' => 'Đường dẫn ảnh đại diện không hợp lệ.',
        ];
    }
}
