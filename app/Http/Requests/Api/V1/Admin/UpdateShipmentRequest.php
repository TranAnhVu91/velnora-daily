<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Cập nhật vận đơn thủ công: mã vận đơn/đơn vị/trạng thái + ghi chú lịch sử. */
class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('shipment');
        $id = is_numeric($id) ? (int) $id : null;

        return [
            'tracking_number' => ['sometimes', 'nullable', 'string', 'max:100',
                Rule::unique('shipments', 'tracking_number')->ignore($id)],
            'carrier' => ['sometimes', 'nullable', 'string', 'max:64'],
            'shipping_status' => ['sometimes', 'string',
                Rule::in(['pending', 'shipped', 'delivered', 'delivery_failed', 'cancelled'])],
            'location' => ['sometimes', 'nullable', 'string', 'max:255'],
            'note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'tracking_number.unique' => 'Mã vận đơn đã được dùng cho vận đơn khác.',
            'shipping_status.in' => 'Trạng thái vận chuyển không hợp lệ.',
        ];
    }
}
