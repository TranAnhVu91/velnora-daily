<?php

namespace App\Http\Requests\Api\V1\Admin\Concerns;

use Illuminate\Validation\Rule;

/**
 * Quy tắc chung cho biến động tồn: variant còn tồn tại (chưa xóa mềm),
 * kho tồn tại, reference_type/reference_id phải đi thành cặp,
 * idempotency_key lấy từ body hoặc header Idempotency-Key.
 * Chỉ validated() được dùng ở controller (chống mass assignment).
 */
trait StockMovementRules
{
    protected function prepareStockMovement(): void
    {
        $merge = [];
        if (! $this->filled('product_variant_id') && $this->filled('variant_id')) {
            $merge['product_variant_id'] = $this->input('variant_id');
        }
        if (! $this->filled('idempotency_key') && $this->header('Idempotency-Key')) {
            $merge['idempotency_key'] = $this->header('Idempotency-Key');
        }
        if (is_string($this->input('reason'))) {
            $merge['reason'] = trim($this->input('reason'));
        }
        if ($merge) {
            $this->merge($merge);
        }
    }

    protected function variantRule(): array
    {
        return ['required', 'integer', 'min:1',
            Rule::exists('product_variants', 'id')->whereNull('deleted_at')];
    }

    protected function warehouseRule(): array
    {
        return ['required', 'integer', 'min:1', Rule::exists('warehouses', 'id')];
    }

    protected function referenceRules(bool $reasonRequired): array
    {
        return [
            'reason' => [$reasonRequired ? 'required' : 'nullable', 'string', 'max:200'],
            'reference_type' => ['nullable', 'string', 'max:100', 'required_with:reference_id',
                'regex:/^[A-Za-z0-9_\\\\.:\/-]+$/'],
            'reference_id' => ['nullable', 'integer', 'min:1', 'required_with:reference_type'],
            'idempotency_key' => ['nullable', 'string', 'min:8', 'max:128',
                'regex:/^[A-Za-z0-9._:\/-]+$/'],
        ];
    }
}
