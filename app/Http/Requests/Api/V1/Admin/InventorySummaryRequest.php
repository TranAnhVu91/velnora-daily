<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

/** Tham số dashboard tồn + đối soát sổ cái. */
class InventorySummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('only_discrepancies') && is_string($this->input('only_discrepancies'))) {
            $v = strtolower($this->input('only_discrepancies'));
            if (in_array($v, ['1', 'true', 'yes'], true)) {
                $this->merge(['only_discrepancies' => true]);
            } elseif (in_array($v, ['0', 'false', 'no'], true)) {
                $this->merge(['only_discrepancies' => false]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'product_variant_id' => ['nullable', 'integer', 'min:1'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'only_discrepancies' => ['nullable', 'boolean'],
        ];
    }

    public function filters(): array
    {
        $data = $this->validated();
        $data['per_page'] = (int) ($data['per_page'] ?? 20);
        $data['page'] = (int) ($data['page'] ?? 1);
        $data['product_variant_id'] = $data['product_variant_id'] ?? $data['variant_id'] ?? null;

        return $data;
    }
}
