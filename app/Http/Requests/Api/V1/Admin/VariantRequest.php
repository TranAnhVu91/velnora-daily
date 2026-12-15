<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

abstract class VariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function variantId(): ?int
    {
        $id = $this->route('variant');

        return is_numeric($id) ? (int) $id : null;
    }

    protected function baseRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        $id = $this->variantId();

        return [
            'sku' => [$req, 'string', 'max:100', Rule::unique('product_variants', 'sku')->ignore($id)],
            'barcode' => ['nullable', 'string', 'max:100', Rule::unique('product_variants', 'barcode')->ignore($id)],
            'color_id' => ['nullable', 'integer', Rule::exists('colors', 'id')],
            'size_id' => ['nullable', 'integer', Rule::exists('sizes', 'id')],
            'price' => [$creating ? 'nullable' : 'sometimes', 'numeric', 'min:0', 'max:999999999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0'],
            'cost_price' => ['nullable', 'numeric', 'min:0'],
            'weight_grams' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $price = $this->input('price');
            $compare = $this->input('compare_at_price');
            if ($price !== null && $compare !== null && is_numeric($price) && is_numeric($compare) && (float) $compare < (float) $price) {
                $v->errors()->add('compare_at_price', 'Giá so sánh không được thấp hơn giá bán.');
            }
        });
    }
}
