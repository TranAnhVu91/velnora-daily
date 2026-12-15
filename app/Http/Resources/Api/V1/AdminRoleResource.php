<?php

namespace App\Http\Resources\Api\V1;

use App\Services\Api\StaffRbacService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Vai trò + số nhân viên/số quyền; is_system/is_immutable cho UI khóa thao tác. */
class AdminRoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'is_system' => in_array($this->name, StaffRbacService::SYSTEM_ROLES, true),
            'is_immutable' => in_array($this->name, StaffRbacService::IMMUTABLE_ROLES, true),
            'users_count' => isset($this->users_count) ? (int) $this->users_count : null,
            'permissions_count' => isset($this->permissions_count) ? (int) $this->permissions_count : null,
            'permission_ids' => $this->relationLoaded('permissions')
                ? $this->permissions->pluck('id')->values()->all() : null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
