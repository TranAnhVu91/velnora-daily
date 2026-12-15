<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Thao tác hàng loạt trên sản phẩm (Giai đoạn 3 Admin).
 * Quyền kiểm tra theo từng action ở controller (delete/update), không tin frontend.
 */
class BulkProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy kiểm tra trong controller theo action.
    }

    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['delete', 'status', 'assign_category'])],
            'ids' => ['required', 'array', 'min:1', 'max:200'],
            'ids.*' => ['integer', 'min:1'],
            'status' => ['required_if:action,status', 'nullable', Rule::in(['draft', 'active', 'inactive', 'archived'])],
            'category_id' => ['required_if:action,assign_category', 'nullable', 'integer',
                Rule::exists('categories', 'id')->whereNull('deleted_at')],
        ];
    }

    public function messages(): array
    {
        return [
            'ids.required' => 'Vui lòng chọn ít nhất một sản phẩm.',
            'ids.max' => 'Mỗi lần thao tác tối đa 200 sản phẩm.',
            'status.required_if' => 'Vui lòng chọn trạng thái cần áp dụng.',
            'category_id.required_if' => 'Vui lòng chọn danh mục cần gán.',
            'category_id.exists' => 'Danh mục không tồn tại hoặc đã bị xóa.',
        ];
    }
}
