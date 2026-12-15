<?php

namespace App\Http\Requests\Api\V1\Cart;

use App\Services\Api\CartService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('product_variant_id') && $this->has('variant_id')) {
            $this->merge(['product_variant_id' => $this->input('variant_id')]);
        }
    }

    public function rules(): array
    {
        return [
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY_PER_LINE],
            'product_variant_id' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            if ($this->input('quantity') === null && $this->input('product_variant_id') === null) {
                $v->errors()->add('quantity', 'Vui lòng gửi số lượng hoặc biến thể mới.');
            }
        });
    }
}
