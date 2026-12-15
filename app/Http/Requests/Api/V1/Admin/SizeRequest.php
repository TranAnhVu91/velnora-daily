<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class SizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
    }

    protected function baseRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        $id = $this->route('size');
        $id = is_numeric($id) ? (int) $id : null;

        return [
            'name' => [$req, 'string', 'max:100'],
            'code' => [$req, 'string', 'max:50', 'regex:/^[A-Z0-9]+(?:[-_][A-Z0-9]+)*$/',
                Rule::unique('sizes', 'code')->ignore($id)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['code.regex' => 'Mã kích thước chỉ gồm chữ in hoa, số, dấu gạch ngang hoặc gạch dưới.'];
    }
}
