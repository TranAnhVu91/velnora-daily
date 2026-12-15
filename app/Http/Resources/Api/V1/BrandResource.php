<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BrandResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // additional không truyền xuống từng item của collection nên nhận diện thêm theo route admin.
        $admin = (bool) ($this->additional['admin'] ?? false) || $request->is('api/v1/admin/*');

        return [
            'id' => $this->id, 'name' => $this->name, 'slug' => $this->slug,
            'description' => $this->description, 'logo_path' => $this->logo_path,
            'logo_url' => $this->logo_path ? (str_starts_with($this->logo_path, '/') ? url($this->logo_path) : $this->logo_path) : null,
            'status' => $this->when($admin, $this->status),
            'sort_order' => $this->sort_order,
            'products_count' => $this->when(isset($this->products_count), $this->products_count),
            'deleted_at' => $this->when($admin, $this->deleted_at?->toIso8601String()),
        ];
    }
}
