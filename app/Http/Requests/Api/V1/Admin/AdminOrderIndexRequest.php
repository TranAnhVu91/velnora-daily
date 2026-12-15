<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\Customer\OrderIndexRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminOrderIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'order_status' => ['sometimes', 'nullable', 'string', Rule::in(OrderIndexRequest::ORDER_STATUSES)],
            'payment_status' => ['sometimes', 'nullable', 'string', Rule::in(OrderIndexRequest::PAYMENT_STATUSES)],
            'fulfillment_status' => ['sometimes', 'nullable', 'string', Rule::in(['unfulfilled', 'partially_fulfilled', 'fulfilled', 'cancelled'])],
            'shipping_status' => ['sometimes', 'nullable', 'string',
                Rule::in(['pending', 'shipped', 'delivered', 'delivery_failed', 'cancelled', 'returned'])],
            'payment_method' => ['sometimes', 'nullable', 'string', 'max:64'],
            'shipping_method' => ['sometimes', 'nullable', 'string', 'max:64'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:date_from'],
            'min_total' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'max_total' => ['sometimes', 'nullable', 'numeric', 'min:0', 'gte:min_total'],
            'sort' => ['sometimes', 'string', Rule::in(['newest', 'oldest', 'total_desc', 'total_asc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.in' => 'Trạng thái đơn hàng không hợp lệ.',
            'payment_status.in' => 'Trạng thái thanh toán không hợp lệ.',
            'fulfillment_status.in' => 'Trạng thái xử lý hàng không hợp lệ.',
            'per_page.max' => 'Mỗi trang tối đa 50 đơn hàng.',
        ];
    }
}
