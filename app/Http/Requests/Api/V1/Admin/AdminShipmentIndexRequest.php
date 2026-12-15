<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminShipmentIndexRequest extends FormRequest
{
    public const STATUSES = ['pending', 'shipped', 'delivered', 'delivery_failed', 'cancelled', 'returned'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'shipping_status' => ['sometimes', 'nullable', 'string', Rule::in(self::STATUSES)],
            'method' => ['sometimes', 'nullable', 'string', 'max:64'],
            'keyword' => ['sometimes', 'nullable', 'string', 'max:100'],
            'date_from' => ['sometimes', 'nullable', 'date'],
            'date_to' => ['sometimes', 'nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['sometimes', 'string', Rule::in(['newest', 'oldest'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
