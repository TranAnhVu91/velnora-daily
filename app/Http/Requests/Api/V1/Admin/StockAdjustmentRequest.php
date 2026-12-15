<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\Concerns\StockMovementRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/** Điều chỉnh kiểm kê: đúng một trong delta (khác 0) / set_on_hand, reason bắt buộc. */
class StockAdjustmentRequest extends FormRequest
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
            'warehouse_id' => $this->warehouseRule(),
            'delta' => ['nullable', 'integer', 'min:-1000000', 'max:1000000', 'not_in:0'],
            'set_on_hand' => ['nullable', 'integer', 'min:0', 'max:1000000'],
        ], $this->referenceRules(true));
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $hasDelta = $this->input('delta') !== null && $this->input('delta') !== '';
            $hasSet = $this->input('set_on_hand') !== null && $this->input('set_on_hand') !== '';
            if ($hasDelta === $hasSet) {
                $v->errors()->add('delta', 'Cần đúng một trong delta hoặc set_on_hand.');
            }
        });
    }
}
