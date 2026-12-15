<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SizeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'name' => $this->name, 'code' => $this->code,
            'sort_order' => $this->sort_order, 'is_active' => (bool) $this->is_active,
            'variants_count' => $this->when(isset($this->variants_count), $this->variants_count),
        ];
    }
}
