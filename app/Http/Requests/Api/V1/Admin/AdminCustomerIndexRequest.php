<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminCustomerIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keyword' => ['sometimes', 'nullable', 'string', 'max:100'],
            'status' => ['sometimes', 'nullable', 'string', Rule::in(['active', 'inactive'])],
            'email_verified' => ['sometimes', 'nullable', 'string', Rule::in(['yes', 'no'])],
            'purchased' => ['sometimes', 'nullable', 'string', Rule::in(['yes', 'no'])],
            'from' => ['sometimes', 'nullable', 'date'],
            'to' => ['sometimes', 'nullable', 'date', 'after_or_equal:from'],
            'trashed' => ['sometimes', 'nullable', 'string', Rule::in(['only', 'with'])],
            'sort' => ['sometimes', 'string',
                Rule::in(['newest', 'oldest', 'name_asc', 'spent_desc', 'spent_asc', 'orders_desc', 'last_order_desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
