<?php

namespace App\Http\Requests\Api\V1\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends FormRequest
{
    public const ORDER_STATUSES = ['pending', 'confirmed', 'processing', 'shipping', 'delivery_failed', 'delivered', 'completed', 'cancelled', 'returned'];

    public const PAYMENT_STATUSES = ['unpaid', 'pending', 'processing', 'paid', 'failed', 'cancelled', 'refund_pending', 'refunded', 'partially_refunded'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        // Alias thân thiện: status -> order_status, q/search -> keyword.
        $merge = [];
        if (! $this->filled('order_status') && $this->filled('status')) {
            $merge['order_status'] = $this->input('status');
        }
        if (! $this->filled('keyword')) {
            $merge['keyword'] = $this->input('q') ?? $this->input('search');
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'order_status' => ['sometimes', 'nullable', 'string', Rule::in(self::ORDER_STATUSES)],
            'payment_status' => ['sometimes', 'nullable', 'string', Rule::in(self::PAYMENT_STATUSES)],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:100'],
            'sort' => ['sometimes', 'string', Rule::in(['newest', 'oldest', 'total_desc', 'total_asc', 'total'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_status.in' => 'Trạng thái đơn hàng không hợp lệ.',
            'payment_status.in' => 'Trạng thái thanh toán không hợp lệ.',
            'sort.in' => 'Cách sắp xếp không hợp lệ.',
            'per_page.max' => 'Mỗi trang tối đa 50 đơn hàng.',
        ];
    }
}
