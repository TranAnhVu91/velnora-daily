<?php

namespace App\Http\Requests\Api\V1\Review;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ModerateReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'reject', 'hide'])],
            // Lý do bắt buộc khi từ chối để khách biết cần sửa gì; lưu vào audit log
            // (schema product_reviews không có cột lý do kiểm duyệt).
            'reason' => ['nullable', 'required_if:action,reject', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Vui lòng chọn thao tác kiểm duyệt.',
            'action.in' => 'Thao tác kiểm duyệt không hợp lệ.',
            'reason.required_if' => 'Vui lòng nhập lý do từ chối đánh giá.',
            'reason.max' => 'Lý do kiểm duyệt tối đa 500 ký tự.',
        ];
    }
}
