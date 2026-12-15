<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class ProductImageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $path = $this->image_path;
        $url = match (true) {
            is_string($path) && str_starts_with($path, 'http') => $path,
            is_string($path) && str_starts_with($path, '/') => url($path),
            is_string($path) && $path !== '' => Storage::disk('public')->url($path),
            default => null,
        };

        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'product_variant_id' => $this->product_variant_id,
            'image_path' => $path,
            'url' => $url,
            'alt_text' => $this->alt_text,
            'sort_order' => $this->sort_order,
            'is_primary' => (bool) $this->is_primary,
        ];
    }
}
