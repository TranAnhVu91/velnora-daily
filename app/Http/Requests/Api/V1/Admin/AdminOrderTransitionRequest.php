<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Chuyển trạng thái đơn theo máy trạng thái của OrderService:
 * confirm → process → ship → deliver → complete; delivery_failed từ shipping
 * (giao lại bằng ship hoặc hủy); cancel giải phóng tồn; mark_paid ghi nhận
 * thanh toán thủ công (COD/chuyển khoản đã đối soát).
 */
class AdminOrderTransitionRequest extends FormRequest
{
    public const ACTIONS = ['confirm', 'process', 'ship', 'deliver', 'complete', 'delivery_failed', 'cancel', 'mark_paid'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', Rule::in(self::ACTIONS)],
            'note' => ['nullable', 'string', 'max:500'],
            // Hủy đơn bắt buộc lý do để đối soát + thông báo khách.
            'reason' => ['nullable', 'string', 'max:500', 'required_if:action,cancel'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'carrier' => ['nullable', 'string', 'max:64'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Vui lòng chọn thao tác chuyển trạng thái.',
            'action.in' => 'Thao tác chuyển trạng thái không hợp lệ.',
            'reason.required_if' => 'Vui lòng nhập lý do hủy đơn.',
        ];
    }
}
