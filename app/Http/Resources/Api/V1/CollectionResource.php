<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // additional không truyền xuống từng item của collection nên nhận diện thêm theo route admin.
        $admin = (bool) ($this->additional['admin'] ?? false) || $request->is('api/v1/admin/*');

        return [
            'id' => $this->id, 'name' => $this->name, 'slug' => $this->slug,
            'description' => $this->description, 'image_path' => $this->image_path,
            'image_url' => $this->image_path ? (str_starts_with($this->image_path, '/') ? url($this->image_path) : $this->image_path) : null,
            'status' => $this->when($admin, $this->status),
            'sort_order' => $this->sort_order,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'products_count' => $this->when(isset($this->products_count), $this->products_count),
            'deleted_at' => $this->when($admin, $this->deleted_at?->toIso8601String()),
        ];
    }
}
