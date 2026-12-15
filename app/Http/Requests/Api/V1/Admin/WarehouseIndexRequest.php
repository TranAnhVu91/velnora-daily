<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WarehouseIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_default') && is_string($this->input('is_default'))) {
            $v = strtolower($this->input('is_default'));
            if (in_array($v, ['1', 'true', 'yes'], true)) {
                $this->merge(['is_default' => true]);
            } elseif (in_array($v, ['0', 'false', 'no'], true)) {
                $this->merge(['is_default' => false]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'is_default' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'code_asc', 'code_desc', 'newest', 'oldest'])],
        ];
    }

    public function filters(): array
    {
        $data = $this->validated();
        $data['per_page'] = (int) ($data['per_page'] ?? 20);
        $data['page'] = (int) ($data['page'] ?? 1);

        return $data;
    }
}
