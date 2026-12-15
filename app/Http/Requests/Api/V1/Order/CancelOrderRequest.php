<?php

namespace App\Http\Requests\Api\V1\Order;

use Illuminate\Foundation\Http\FormRequest;

/** Hủy đơn: lý do tùy chọn; guest hủy kèm contact xác thực như tra cứu. */
class CancelOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
            'contact' => ['nullable', 'string', 'max:255'],
        ];
    }
}
