<?php

namespace App\Http\Requests\Api\V1\Cart;

use App\Services\Api\CartService;
use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Chấp nhận alias variant_id; giá/tổng tiền client gửi bị bỏ qua hoàn toàn.
        if (! $this->has('product_variant_id') && $this->has('variant_id')) {
            $this->merge(['product_variant_id' => $this->input('variant_id')]);
        }
    }

    public function rules(): array
    {
        return [
            'product_variant_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_QUANTITY_PER_LINE],
        ];
    }

    public function messages(): array
    {
        return [
            'product_variant_id.required' => 'Vui lòng chọn biến thể sản phẩm (màu và size).',
            'quantity.min' => 'Số lượng phải từ 1 trở lên.',
            'quantity.max' => 'Mỗi sản phẩm trong giỏ tối đa '.CartService::MAX_QUANTITY_PER_LINE.' chiếc.',
        ];
    }
}
