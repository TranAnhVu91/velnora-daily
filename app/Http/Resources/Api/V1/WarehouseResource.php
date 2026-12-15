<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WarehouseResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $this->address,
            'province' => $this->province,
            'phone' => $this->phone,
            'status' => $this->status,
            'is_default' => (bool) $this->is_default,
            'inventory_rows_count' => $this->when(isset($this->inventory_count), (int) $this->inventory_count),
            'total_on_hand' => $this->when(isset($this->inventory_count), (int) $this->inventory_sum_quantity_on_hand),
            'total_reserved' => $this->when(isset($this->inventory_count), (int) $this->inventory_sum_quantity_reserved),
            'total_available' => $this->when(isset($this->inventory_count), (int) $this->inventory_sum_quantity_available),
            'transactions_count' => $this->when(isset($this->inventory_transactions_count), (int) $this->inventory_transactions_count),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
