<?php

namespace App\Http\Requests\Api\V1\Wishlist;

use Illuminate\Foundation\Http\FormRequest;

class CheckWishlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_ids' => ['required', 'array', 'max:200'],
            'product_ids.*' => ['integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_ids.required' => 'Vui lòng gửi danh sách sản phẩm cần kiểm tra.',
            'product_ids.max' => 'Mỗi lần kiểm tra tối đa 200 sản phẩm.',
        ];
    }
}
