<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\Concerns\StockMovementRules;
use Illuminate\Foundation\Http\FormRequest;

/** Chuyển kho: kho nguồn != kho đích, reason bắt buộc. */
class StockTransferRequest extends FormRequest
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
        return array_merge([
            'product_variant_id' => $this->variantRule(),
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'from_warehouse_id' => $this->warehouseRule(),
            'to_warehouse_id' => array_merge($this->warehouseRule(), ['different:from_warehouse_id']),
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], $this->referenceRules(true));
    }
}
