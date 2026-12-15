<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminCouponIndexRequest extends FormRequest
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
            'discount_type' => ['sometimes', 'nullable', 'string',
                Rule::in(['percentage', 'fixed_amount', 'fixed', 'free_shipping'])],
            'trashed' => ['sometimes', 'nullable', 'string', Rule::in(['only', 'with'])],
            'sort' => ['sometimes', 'string',
                Rule::in(['newest', 'oldest', 'code_asc', 'expires_asc', 'used_desc'])],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:50'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
