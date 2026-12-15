<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\RoleRequest;
use App\Http\Requests\Api\V1\Admin\SyncRolePermissionsRequest;
use App\Http\Resources\Api\V1\AdminRoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Api\StaffRbacService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Vai trò & ma trận phân quyền (Giai đoạn 8, roles.manage).
 * Vai trò hệ thống không xóa/đổi tên; Super Admin + Customer bất biến.
 * Đổi quyền của vai trò thu hồi token mọi nhân viên thuộc vai trò đó.
 */
class RoleController extends Controller
{
    use AuditsAdminActions;

    public function __construct(private readonly StaffRbacService $rbac) {}

    public function index(): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id')
            ->withCount(['users', 'permissions'])
            ->orderByRaw("CASE name WHEN 'Super Admin' THEN 0 WHEN 'Admin' THEN 1 WHEN 'Customer' THEN 99 ELSE 50 END")
            ->orderBy('name')
            ->get();

        return ApiResponse::success(
            AdminRoleResource::collection($roles)->resolve(),
            'Lấy danh sách vai trò thành công.'
        );
    }

    /** Danh mục permission theo nhóm cho ma trận phân quyền. */
    public function permissions(): JsonResponse
    {
        Gate::authorize('viewAny', Role::class);

        $permissions = Permission::query()->orderBy('name')->get()
            ->map(fn (Permission $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'group' => str_contains($p->name, '.') ? strstr($p->name, '.', true) : $p->name,
                'description' => $p->description,
            ])->values()->all();

        return ApiResponse::success($permissions, 'Lấy danh mục quyền thành công.');
    }

    public function store(RoleRequest $request): JsonResponse
    {
        Gate::authorize('create', Role::class);
        $data = $request->validated();
        $permissions = isset($data['permission_ids'])
            ? $this->rbac->assertAssignablePermissions($request->user(), $data['permission_ids'])
            : collect();

        $role = DB::transaction(function () use ($data, $permissions) {
            $role = Role::create([
                'name' => $data['name'],
                'guard_name' => 'web',
                'description' => $data['description'] ?? $data['name'],
            ]);
            $role->permissions()->sync($permissions->pluck('id'));

            return $role;
        });

        $this->audit($request, 'roles.created', $role, null, [
            'name' => $role->name, 'permissions' => $permissions->pluck('name')->all(),
        ]);

        return ApiResponse::success(
            (new AdminRoleResource($this->loadRole($role->id)))->resolve(),
            'Đã tạo vai trò.', 201
        );
    }

    public function update(RoleRequest $request, int $role): JsonResponse
    {
        Gate::authorize('update', Role::class);
        $record = Role::findOrFail($role);
        $this->assertMutable($record);
        $data = $request->validated();

        $old = ['name' => $record->name, 'description' => $record->description];
        $fill = [];
        if (array_key_exists('description', $data)) {
            $fill['description'] = $data['description'];
        }
        if (array_key_exists('name', $data) && $data['name'] !== $record->name) {
            if (in_array($record->name, StaffRbacService::SYSTEM_ROLES, true)) {
                throw ValidationException::withMessages([
                    'name' => ['Không đổi tên vai trò hệ thống.'],
                ]);
            }
            $fill['name'] = $data['name'];
        }
        if ($fill) {
            $record->forceFill($fill)->save();
        }

        $this->audit($request, 'roles.updated', $record, $old, [
            'name' => $record->name, 'description' => $record->description,
        ]);

        return ApiResponse::success(
            (new AdminRoleResource($this->loadRole($record->id)))->resolve(),
            'Đã cập nhật vai trò.'
        );
    }

    public function destroy(Request $request, int $role): JsonResponse
    {
        Gate::authorize('delete', Role::class);
        $record = Role::withCount('users')->findOrFail($role);
        $this->assertMutable($record);
        if (in_array($record->name, StaffRbacService::SYSTEM_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => ['Không xóa vai trò hệ thống.'],
            ]);
        }
        if ($record->users_count > 0) {
            throw ValidationException::withMessages([
                'role' => ["Vai trò đang có {$record->users_count} nhân viên. Hãy chuyển nhân viên sang vai trò khác trước khi xóa."],
            ]);
        }

        $old = ['name' => $record->name];
        DB::transaction(function () use ($record) {
            $record->permissions()->detach();
            $record->delete();
        });
        $this->audit($request, 'roles.deleted', $record, $old, ['deleted' => true]);

        return ApiResponse::success(null, 'Đã xóa vai trò.');
    }

    /** Lưu ma trận quyền cho một vai trò; thu hồi token nhân viên liên quan. */
    public function syncPermissions(SyncRolePermissionsRequest $request, int $role): JsonResponse
    {
        Gate::authorize('update', Role::class);
        $record = Role::with('permissions')->findOrFail($role);
        $this->assertMutable($record);
        $actor = $request->user();

        $oldNames = $record->permissions->pluck('name')->all();
        $permissions = $this->rbac->assertAssignablePermissions($actor, $request->validated()['permission_ids']);
        if (! $this->rbac->isSuperAdmin($actor)) {
            // Người không phải Super Admin cũng không gỡ quyền mình không có.
            $exceeding = collect($oldNames)->diff($this->rbac->effectivePermissions($actor));
            if ($exceeding->isNotEmpty()) {
                throw new HttpException(403, 'Vai trò này có quyền vượt quá quyền của bạn: '.$exceeding->implode(', ').'.');
            }
        }

        $revoked = DB::transaction(function () use ($record, $permissions) {
            $record->permissions()->sync($permissions->pluck('id'));

            return User::whereHas('roles', fn ($q) => $q->where('roles.id', $record->id))
                ->get()->sum(fn (User $u) => $u->tokens()->delete());
        });

        $this->audit($request, 'roles.permissions_synced', $record,
            ['permissions' => $oldNames],
            ['permissions' => $permissions->pluck('name')->all(), 'revoked_tokens' => $revoked]);

        return ApiResponse::success(
            (new AdminRoleResource($this->loadRole($record->id)))->resolve(),
            'Đã lưu phân quyền và thu hồi phiên đăng nhập của nhân viên thuộc vai trò này.'
        );
    }

    private function assertMutable(Role $role): void
    {
        if (in_array($role->name, StaffRbacService::IMMUTABLE_ROLES, true)) {
            throw ValidationException::withMessages([
                'role' => ["Vai trò {$role->name} là vai trò hệ thống bất biến, không sửa hoặc xóa qua Admin."],
            ]);
        }
    }

    private function loadRole(int $id): Role
    {
        return Role::with('permissions:id')->withCount(['users', 'permissions'])->findOrFail($id);
    }
}
