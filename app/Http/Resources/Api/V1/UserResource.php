<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Permission;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $roles = $this->relationLoaded('roles') ? $this->roles : $this->roles()->with('permissions')->get();
        $permissions = $roles->flatMap(fn ($r) => $r->relationLoaded('permissions') ? $r->permissions->pluck('name') : [])
            ->merge($this->permissions()->pluck('name'))->unique()->values();
        if ($roles->contains('name', 'Super Admin')) {
            $permissions = Permission::pluck('name');
        }
        $profile = $this->relationLoaded('profile') ? $this->profile : $this->profile()->first();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            // null = chưa xác minh email; hiện không bắt buộc xác minh để mua hàng.
            'email_verified_at' => $this->email_verified_at?->toIso8601String(),
            'phone_verified_at' => $this->phone_verified_at?->toIso8601String(),
            'profile' => $profile ? (new CustomerProfileResource($profile))->resolve($request) : null,
            'roles' => $roles->pluck('name')->values()->all(),
            'permissions' => $permissions->all(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
