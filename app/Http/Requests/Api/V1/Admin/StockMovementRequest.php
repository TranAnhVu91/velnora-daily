<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\Concerns\StockMovementRules;
use Illuminate\Foundation\Http\FormRequest;

/** Nhập/xuất/hỏng/hoàn hàng. reason bắt buộc với export/damage. */
class StockMovementRequest extends FormRequest
{
    use StockMovementRules;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->prepareStockMovement();
    }

    public function rules(): array
    {
        $operation = $this->route()?->getName() ?? '';
        $reasonRequired = str_ends_with($operation, '.export') || str_ends_with($operation, '.damage');

        return array_merge([
            'product_variant_id' => $this->variantRule(),
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'warehouse_id' => $this->warehouseRule(),
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], $this->referenceRules($reasonRequired));
    }
}
