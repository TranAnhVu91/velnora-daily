<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Ghi nhận hoàn tiền thủ công sau khi đã chuyển tiền thật ngoài hệ thống
 * (chưa tích hợp cổng thanh toán). Bắt buộc số tiền + lý do để đối soát.
 */
class RefundPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'reference' => ['nullable', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'amount.required' => 'Vui lòng nhập số tiền hoàn.',
            'amount.gt' => 'Số tiền hoàn phải lớn hơn 0.',
            'reason.required' => 'Vui lòng nhập lý do hoàn tiền.',
        ];
    }
}
