<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Quy tắc chung tạo/sửa sản phẩm; lớp con đặt required/sometimes + ignore unique. */
abstract class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    } // Policy kiểm tra ở controller

    protected function productId(): ?int
    {
        $id = $this->route('product');

        return is_numeric($id) ? (int) $id : null;
    }

    protected function baseRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        $id = $this->productId();

        return [
            'name' => [$req, 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('products', 'slug')->ignore($id)],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($id)],
            'brand_id' => ['nullable', 'integer', Rule::exists('brands', 'id')->whereNull('deleted_at')],
            'short_description' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:20000'],
            'material' => ['nullable', 'string', 'max:255'],
            'care_instructions' => ['nullable', 'string', 'max:2000'],
            'price' => [$req, 'numeric', 'min:0', 'max:999999999999'],
            'compare_at_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'cost_price' => ['nullable', 'numeric', 'min:0', 'max:999999999999'],
            'status' => ['nullable', Rule::in(['draft', 'active', 'inactive', 'archived'])],
            'is_featured' => ['nullable', 'boolean'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'category_ids' => ['nullable', 'array', 'max:50'],
            'category_ids.*' => ['integer', 'distinct', Rule::exists('categories', 'id')->whereNull('deleted_at')],
            'primary_category_id' => ['nullable', 'integer'],
            'collection_ids' => ['nullable', 'array', 'max:50'],
            'collection_ids.*' => ['integer', 'distinct', Rule::exists('collections', 'id')->whereNull('deleted_at')],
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
            $primary = $this->input('primary_category_id');
            $cats = $this->input('category_ids');
            if ($primary !== null && is_array($cats) && ! in_array((int) $primary, array_map('intval', $cats), true)) {
                $v->errors()->add('primary_category_id', 'Danh mục chính phải nằm trong category_ids.');
            }
        });
    }
}
