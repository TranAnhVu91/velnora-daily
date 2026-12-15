<?php

namespace App\Http\Requests\Api\V1\Review;

use Illuminate\Foundation\Http\FormRequest;

class StoreReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_item_id' => ['required', 'integer', 'min:1'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'title' => ['nullable', 'string', 'max:120'],
            'content' => ['required', 'string', 'min:5', 'max:2000'],
            'images' => ['nullable', 'array', 'max:3'],
            'images.*' => ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_item_id.required' => 'Vui lòng chọn sản phẩm đã mua để đánh giá.',
            'rating.required' => 'Vui lòng chọn số sao đánh giá.',
            'rating.between' => 'Số sao đánh giá phải từ 1 đến 5.',
            'title.max' => 'Tiêu đề đánh giá tối đa 120 ký tự.',
            'content.required' => 'Vui lòng nhập nội dung đánh giá.',
            'content.min' => 'Nội dung đánh giá cần ít nhất 5 ký tự.',
            'content.max' => 'Nội dung đánh giá tối đa 2.000 ký tự.',
            'images.max' => 'Mỗi đánh giá tối đa 3 ảnh.',
            'images.*.image' => 'Tệp đính kèm phải là ảnh hợp lệ.',
            'images.*.mimes' => 'Ảnh đánh giá chỉ chấp nhận JPG, PNG hoặc WebP.',
            'images.*.max' => 'Mỗi ảnh đánh giá tối đa 5 MB.',
        ];
    }
}
