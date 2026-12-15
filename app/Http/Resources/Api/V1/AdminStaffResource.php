<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Carbon;

/**
 * Nhân viên phía quản trị. Không bao giờ trả password/remember_token/token.
 * last_login_at suy ra từ audit admin.login (schema không có cột riêng).
 */
class AdminStaffResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $profile = $this->relationLoaded('profile') ? $this->profile : null;
        $roles = $this->relationLoaded('roles') ? $this->roles : collect();

        $data = [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'status' => $this->status,
            'email_verified' => $this->email_verified_at !== null,
            'avatar_path' => $profile?->avatar_path,
            'roles' => $roles->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])->values()->all(),
            'last_login_at' => $this->last_login_at
                ? Carbon::parse($this->last_login_at)->toIso8601String() : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'deleted_at' => $this->deleted_at?->toIso8601String(),
        ];

        if (isset($this->effective_permissions)) {
            $data['permissions'] = $this->effective_permissions;
        }

        return $data;
    }
}
