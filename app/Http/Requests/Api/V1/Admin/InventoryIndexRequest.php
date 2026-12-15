<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Services\Api\AdminInventoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Lọc/tìm/sắp xếp/phân trang danh sách tồn kho + cảnh báo tồn. */
class InventoryIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy kiểm tra ở controller
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['nullable', 'string', 'max:200'],
            'sku' => ['nullable', 'string', 'max:100'],
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'product_variant_id' => ['nullable', 'integer', 'min:1'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'brand_id' => ['nullable', 'integer', 'min:1'],
            'color_id' => ['nullable', 'integer', 'min:1'],
            'size_id' => ['nullable', 'integer', 'min:1'],
            'stock_status' => ['nullable', Rule::in(['in_stock', 'low_stock', 'out_of_stock'])],
            'min_available' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_available' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sort' => ['nullable', Rule::in(AdminInventoryService::INVENTORY_SORTS)],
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
