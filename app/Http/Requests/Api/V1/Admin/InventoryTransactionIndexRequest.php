<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Services\InventoryService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Lọc lịch sử sổ cái inventory_transactions (chỉ đọc). */
class InventoryTransactionIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'keyword' => ['nullable', 'string', 'max:200'],
            'product_variant_id' => ['nullable', 'integer', 'min:1'],
            'variant_id' => ['nullable', 'integer', 'min:1'],
            'product_id' => ['nullable', 'integer', 'min:1'],
            'warehouse_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', Rule::in(InventoryService::TYPES)],
            'transaction_type' => ['nullable', Rule::in(InventoryService::TYPES)],
            'reference_type' => ['nullable', 'string', 'max:255'],
            'reference_id' => ['nullable', 'integer', 'min:1'],
            'order_id' => ['nullable', 'integer', 'min:1'],
            'order_number' => ['nullable', 'string', 'max:100'],
            'created_by' => ['nullable', 'integer', 'min:1'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'sort' => ['nullable', Rule::in(['newest', 'oldest'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $from = $this->input('date_from');
            $to = $this->input('date_to');
            if ($from && $to && strtotime((string) $from) !== false && strtotime((string) $to) !== false
                && strtotime((string) $from) > strtotime((string) $to)) {
                $v->errors()->add('date_from', 'date_from không được sau date_to.');
            }
        });
    }

    public function filters(): array
    {
        $data = $this->validated();
        $data['per_page'] = (int) ($data['per_page'] ?? 20);
        $data['page'] = (int) ($data['page'] ?? 1);
        $data['product_variant_id'] = $data['product_variant_id'] ?? $data['variant_id'] ?? null;
        $data['transaction_type'] = $data['transaction_type'] ?? $data['type'] ?? null;

        return $data;
    }
}
