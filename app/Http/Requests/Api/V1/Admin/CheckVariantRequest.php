<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['nullable', 'string', 'max:100'],
            'color_id' => ['nullable', 'integer', Rule::exists('colors', 'id')],
            'size_id' => ['nullable', 'integer', Rule::exists('sizes', 'id')],
            'ignore_variant_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
