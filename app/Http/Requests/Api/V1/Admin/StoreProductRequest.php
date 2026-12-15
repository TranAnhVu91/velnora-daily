<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Validation\Rule;

class StoreProductRequest extends ProductRequest
{
    public function rules(): array
    {
        return array_merge($this->baseRules(true), [
            'variants' => ['nullable', 'array', 'max:100'],
            'variants.*.sku' => ['required', 'string', 'max:100', 'distinct'],
            'variants.*.barcode' => ['nullable', 'string', 'max:100', 'distinct'],
            'variants.*.color_id' => ['nullable', 'integer', Rule::exists('colors', 'id')],
            'variants.*.size_id' => ['nullable', 'integer', Rule::exists('sizes', 'id')],
            'variants.*.price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.cost_price' => ['nullable', 'numeric', 'min:0'],
            'variants.*.weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'variants.*.status' => ['nullable', Rule::in(['active', 'inactive'])],
        ]);
    }
}
