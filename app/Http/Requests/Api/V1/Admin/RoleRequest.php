<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Tạo/sửa vai trò tùy chỉnh; tên duy nhất theo guard web. */
class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['name', 'description'] as $field) {
            if ($this->has($field) && is_string($this->input($field))) {
                $value = trim($this->input($field));
                $merge[$field] = $value === '' ? null : $value;
            }
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        $roleId = $this->route('role');
        $isUpdate = $roleId !== null;

        return [
            'name' => [$isUpdate ? 'sometimes' : 'required', 'required', 'string', 'max:100',
                Rule::unique('roles', 'name')->ignore($roleId)->where('guard_name', 'web')],
            'description' => ['sometimes', 'nullable', 'string', 'max:255'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Hãy nhập tên vai trò.',
            'name.unique' => 'Tên vai trò này đã tồn tại.',
        ];
    }
}
