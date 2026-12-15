<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_primary' => ['nullable', 'boolean'],
            'product_variant_id' => ['nullable', 'integer',
                Rule::exists('product_variants', 'id')->where('product_id', (int) $this->route('product'))],
        ];
    }
}
