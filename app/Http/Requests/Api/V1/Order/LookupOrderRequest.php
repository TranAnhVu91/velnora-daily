<?php

namespace App\Http\Requests\Api\V1\Order;

use Illuminate\Foundation\Http\FormRequest;

/** Tra cứu đơn guest: mã đơn + số điện thoại hoặc email đã dùng khi đặt. */
class LookupOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'order_number' => is_string($this->input('order_number')) ? strtoupper(trim($this->input('order_number'))) : $this->input('order_number'),
            'contact' => is_string($this->input('contact')) ? trim($this->input('contact')) : $this->input('contact'),
        ]);
    }

    public function rules(): array
    {
        return [
            'order_number' => ['required', 'string', 'max:64'],
            'contact' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'order_number.required' => 'Vui lòng nhập mã đơn hàng.',
            'contact.required' => 'Vui lòng nhập số điện thoại hoặc email đã dùng khi đặt hàng.',
        ];
    }
}
