<?php

namespace App\Http\Requests\Api\V1;

use App\Services\Api\ProductService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Tham số lọc/tìm/sắp xếp/phân trang danh sách sản phẩm (public + admin kế thừa). */
class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['is_featured', 'in_stock'] as $key) {
            if ($this->has($key) && is_string($this->input($key))) {
                $v = strtolower($this->input($key));
                if (in_array($v, ['1', 'true', 'yes'], true)) {
                    $merge[$key] = true;
                } elseif (in_array($v, ['0', 'false', 'no'], true)) {
                    $merge[$key] = false;
                }
            }
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['nullable', 'string', 'max:200'],
            'category' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'brand' => ['nullable', 'string', 'max:255'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'collection' => ['nullable', 'string', 'max:255'],
            'collection_id' => ['nullable', 'integer', 'min:1'],
            'color' => ['nullable', 'string', 'max:100'],
            'color_id' => ['nullable', 'integer', 'min:1'],
            'size' => ['nullable', 'string', 'max:50'],
            'size_id' => ['nullable', 'integer', 'min:1'],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'is_featured' => ['nullable', 'boolean'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(ProductService::SORTS)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $min = $this->input('min_price');
            $max = $this->input('max_price');
            if ($min !== null && $max !== null && is_numeric($min) && is_numeric($max) && (float) $min > (float) $max) {
                $v->errors()->add('min_price', 'Giá tối thiểu không được lớn hơn giá tối đa.');
            }
        });
    }

    public function filters(): array
    {
        $data = $this->validated();
        $data['per_page'] = (int) ($data['per_page'] ?? 20);
        $data['page'] = (int) ($data['page'] ?? 1);

        return $data;
    }
}
