<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminStaffIndexRequest;
use App\Http\Requests\Api\V1\Admin\StoreStaffRequest;
use App\Http\Requests\Api\V1\Admin\UpdateStaffRequest;
use App\Http\Resources\Api\V1\AdminStaffResource;
use App\Models\CustomerProfile;
use App\Models\User;
use App\Services\Api\StaffRbacService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Quản trị nhân viên (Giai đoạn 8, users.manage). Chỉ tài khoản có vai trò
 * nhân sự (khác Customer); khách hàng không thao tác được qua mục này (404).
 * Quy tắc chống tự nâng quyền/bảo vệ Super Admin ở StaffRbacService.
 */
class StaffController extends Controller
{
    use AuditsAdminActions;

    public function __construct(private readonly StaffRbacService $rbac) {}

    public function index(AdminStaffIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAnyStaff', User::class);
        $data = $request->validated();

        $staff = $this->filteredQuery($data)->paginate($data['per_page'] ?? 20);

        return ApiResponse::success(
            AdminStaffResource::collection($staff),
            'Lấy danh sách nhân viên thành công.',
            200,
            ['status_counts' => $this->statusCounts($data)]
        );
    }

    public function show(int $staff): JsonResponse
    {
        Gate::authorize('viewStaff', User::class);
        $record = $this->findStaff($staff, withTrashed: true);
        $record->effective_permissions = $this->rbac->effectivePermissions($record)->all();

        return ApiResponse::success(
            (new AdminStaffResource($record))->resolve(),
            'Lấy chi tiết nhân viên thành công.'
        );
    }

    public function store(StoreStaffRequest $request): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $actor = $request->user();
        $data = $request->validated();
        $roles = $this->rbac->assertAssignableRoles($actor, $data['role_ids']);

        $sendReset = ! empty($data['send_reset']);
        if (empty($data['password']) && ! $sendReset) {
            throw ValidationException::withMessages([
                'password' => ['Hãy nhập mật khẩu tạm hoặc chọn gửi liên kết đặt lại mật khẩu.'],
            ]);
        }

        $record = DB::transaction(function () use ($data, $roles) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                // Không có mật khẩu tạm: mật khẩu ngẫu nhiên, nhân viên đặt lại qua liên kết.
                'password' => Hash::make($data['password'] ?? Str::random(40)),
                'status' => 'active',
            ]);
            $user->roles()->sync($roles->pluck('id'));
            CustomerProfile::create(['user_id' => $user->id]);

            return $user;
        });

        $resetSent = false;
        if ($sendReset && empty($data['password'])) {
            $resetSent = Password::sendResetLink(['email' => $record->email]) === Password::RESET_LINK_SENT;
        }

        $this->audit($request, 'staff.created', $record, null, [
            'name' => $record->name, 'email' => $record->email,
            'roles' => $roles->pluck('name')->all(), 'reset_link_sent' => $resetSent,
        ]);

        $record = $this->findStaff($record->id, withTrashed: true);
        $record->effective_permissions = $this->rbac->effectivePermissions($record)->all();

        return ApiResponse::success(
            (new AdminStaffResource($record))->resolve(),
            $resetSent
                ? 'Đã tạo nhân viên và yêu cầu gửi liên kết đặt lại mật khẩu. Lưu ý: môi trường phát triển dùng MAIL_MAILER=log nên email chỉ ghi vào log, chưa gửi thật.'
                : 'Đã tạo nhân viên với mật khẩu tạm.',
            201
        );
    }

    public function update(UpdateStaffRequest $request, int $staff): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $actor = $request->user();
        $record = $this->findStaff($staff);
        $this->rbac->assertCanManageTarget($actor, $record);
        $data = $request->validated();

        $old = [
            'name' => $record->name, 'email' => $record->email, 'phone' => $record->phone,
            'roles' => $record->roles->pluck('name')->all(),
        ];

        $rolesChanged = false;
        $newRoles = null;
        if (array_key_exists('role_ids', $data)) {
            $currentIds = $record->roles->pluck('id')->sort()->values()->all();
            $requestedIds = collect($data['role_ids'])->unique()->sort()->values()->all();
            if ($currentIds !== $requestedIds) {
                if ($actor->id === $record->id) {
                    throw new HttpException(403, 'Bạn không thể tự sửa vai trò của chính mình.');
                }
                $newRoles = $this->rbac->assertAssignableRoles($actor, $data['role_ids']);
                if ($record->hasRole(StaffRbacService::SUPER_ADMIN)
                    && ! $newRoles->contains('name', StaffRbacService::SUPER_ADMIN)) {
                    $this->rbac->assertNotLastActiveSuperAdmin($record);
                }
                $rolesChanged = true;
            }
        }

        $revoked = DB::transaction(function () use ($record, $data, $newRoles, $rolesChanged) {
            $fill = [];
            foreach (['name', 'email', 'phone'] as $field) {
                if (array_key_exists($field, $data)) {
                    $fill[$field] = $data[$field];
                }
            }
            if (isset($fill['email']) && $fill['email'] !== $record->email) {
                $fill['email_verified_at'] = null;
            }
            if (array_key_exists('phone', $fill) && $fill['phone'] !== $record->phone) {
                $fill['phone_verified_at'] = null;
            }
            if ($fill) {
                $record->forceFill($fill)->save();
            }
            if ($rolesChanged) {
                $record->roles()->sync($newRoles->pluck('id'));

                // Đổi vai trò: thu hồi mọi phiên để quyền mới áp dụng ngay.
                return $record->tokens()->delete();
            }

            return 0;
        });

        $record = $this->findStaff($record->id, withTrashed: true);
        $this->audit($request, 'staff.updated', $record, $old, [
            'name' => $record->name, 'email' => $record->email, 'phone' => $record->phone,
            'roles' => $record->roles->pluck('name')->all(), 'revoked_tokens' => $revoked,
        ]);
        $record->effective_permissions = $this->rbac->effectivePermissions($record)->all();

        return ApiResponse::success(
            (new AdminStaffResource($record))->resolve(),
            $rolesChanged
                ? 'Đã cập nhật nhân viên, đổi vai trò và thu hồi mọi phiên đăng nhập của nhân viên.'
                : 'Đã cập nhật thông tin nhân viên.'
        );
    }

    public function lock(Request $request, int $staff): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $actor = $request->user();
        $record = $this->findStaff($staff);
        $this->assertNotSelf($actor, $record, 'khóa');
        $this->rbac->assertCanManageTarget($actor, $record);
        $this->rbac->assertNotLastActiveSuperAdmin($record);
        if ($record->status !== 'active') {
            throw ValidationException::withMessages(['status' => ['Tài khoản nhân viên đã bị khóa trước đó.']]);
        }

        $revoked = DB::transaction(function () use ($record) {
            $record->forceFill(['status' => 'inactive'])->save();

            return $record->tokens()->delete();
        });
        $this->audit($request, 'staff.locked', $record,
            ['status' => 'active'], ['status' => 'inactive', 'revoked_tokens' => $revoked]);

        return $this->detailResponse($record->id, 'Đã khóa tài khoản nhân viên và thu hồi mọi phiên đăng nhập.');
    }

    public function unlock(Request $request, int $staff): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $record = $this->findStaff($staff);
        $this->rbac->assertCanManageTarget($request->user(), $record);
        if ($record->status === 'active') {
            throw ValidationException::withMessages(['status' => ['Tài khoản nhân viên đang hoạt động.']]);
        }

        $record->forceFill(['status' => 'active'])->save();
        $this->audit($request, 'staff.unlocked', $record,
            ['status' => 'inactive'], ['status' => 'active']);

        return $this->detailResponse($record->id, 'Đã mở khóa tài khoản nhân viên.');
    }

    public function destroy(Request $request, int $staff): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $actor = $request->user();
        $record = $this->findStaff($staff);
        $this->assertNotSelf($actor, $record, 'xóa');
        $this->rbac->assertCanManageTarget($actor, $record);
        $this->rbac->assertNotLastActiveSuperAdmin($record);

        DB::transaction(function () use ($record) {
            $record->tokens()->delete();
            $record->delete();
        });
        $this->audit($request, 'staff.deleted', $record,
            ['status' => $record->status, 'roles' => $record->roles->pluck('name')->all()],
            ['deleted' => true]);

        return ApiResponse::success(null, 'Đã xóa mềm tài khoản nhân viên.');
    }

    public function restore(Request $request, int $staff): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $record = $this->findStaff($staff, withTrashed: true);
        $this->rbac->assertCanManageTarget($request->user(), $record);
        if (! $record->trashed()) {
            throw ValidationException::withMessages(['staff' => ['Tài khoản nhân viên chưa bị xóa.']]);
        }

        $record->restore();
        $this->audit($request, 'staff.restored', $record,
            ['deleted' => true], ['deleted' => false, 'status' => $record->status]);

        return $this->detailResponse($record->id, 'Đã khôi phục tài khoản nhân viên.');
    }

    /** Gửi liên kết đặt lại mật khẩu; không trả token/mật khẩu. */
    public function sendPasswordReset(Request $request, int $staff): JsonResponse
    {
        Gate::authorize('manageStaff', User::class);
        $record = $this->findStaff($staff);
        $this->rbac->assertCanManageTarget($request->user(), $record);
        if ($record->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => ['Tài khoản đang bị khóa; hãy mở khóa trước khi gửi liên kết đặt lại mật khẩu.'],
            ]);
        }

        $status = Password::sendResetLink(['email' => $record->email]);
        if ($status === Password::RESET_THROTTLED) {
            throw ValidationException::withMessages([
                'email' => ['Đã gửi liên kết gần đây, vui lòng chờ ít phút trước khi gửi lại.'],
            ]);
        }
        if ($status !== Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => ['Không gửi được liên kết đặt lại mật khẩu, vui lòng thử lại sau.'],
            ]);
        }

        $this->audit($request, 'staff.password_reset_sent', $record, null, ['email' => $record->email]);

        return ApiResponse::success(null,
            'Đã yêu cầu gửi liên kết đặt lại mật khẩu tới email của nhân viên. '
            .'Lưu ý: môi trường phát triển dùng MAIL_MAILER=log nên email chỉ ghi vào log, chưa gửi thật.');
    }

    private function assertNotSelf(User $actor, User $target, string $action): void
    {
        if ($actor->id === $target->id) {
            throw new HttpException(403, "Bạn không thể tự {$action} tài khoản của chính mình.");
        }
    }

    private function detailResponse(int $id, string $message): JsonResponse
    {
        $record = $this->findStaff($id, withTrashed: true);
        $record->effective_permissions = $this->rbac->effectivePermissions($record)->all();

        return ApiResponse::success((new AdminStaffResource($record))->resolve(), $message);
    }

    /** Chỉ nhân sự (có vai trò khác Customer); khách hàng/không tồn tại => 404. */
    private function findStaff(int $id, bool $withTrashed = false): User
    {
        $query = $this->staffQuery();
        if ($withTrashed) {
            $query->withTrashed();
        }

        return $query->findOrFail($id);
    }

    private function staffQuery(): Builder
    {
        return User::query()
            ->whereHas('roles', fn ($q) => $q->where('roles.name', '!=', StaffRbacService::CUSTOMER))
            ->with(['roles', 'profile'])
            ->addSelect(['users.*', 'last_login_at' => DB::table('activity_logs')
                ->selectRaw('MAX(created_at)')
                ->whereColumn('activity_logs.user_id', 'users.id')
                ->where('activity_logs.action', 'admin.login')]);
    }

    private function filteredQuery(array $data, bool $ignoreStatus = false): Builder
    {
        $query = $this->staffQuery();

        if (($data['trashed'] ?? null) === 'only') {
            $query->onlyTrashed();
        } elseif (($data['trashed'] ?? null) === 'with') {
            $query->withTrashed();
        }
        if (! empty($data['keyword'])) {
            $keyword = '%'.addcslashes(trim($data['keyword']), '%_\\').'%';
            $query->where(fn ($q) => $q->where('users.name', 'like', $keyword)
                ->orWhere('users.email', 'like', $keyword)
                ->orWhere('users.phone', 'like', $keyword));
        }
        if (! $ignoreStatus && ! empty($data['status'])) {
            $data['status'] === 'active'
                ? $query->where('users.status', 'active')
                : $query->where('users.status', '!=', 'active');
        }
        if (! empty($data['role_id'])) {
            $query->whereHas('roles', fn ($q) => $q->where('roles.id', $data['role_id']));
        }

        return match ($data['sort'] ?? 'newest') {
            'oldest' => $query->oldest('users.created_at')->oldest('users.id'),
            'name_asc' => $query->orderBy('users.name')->orderBy('users.id'),
            'last_login_desc' => $query->orderByDesc('last_login_at')->orderByDesc('users.id'),
            default => $query->latest('users.created_at')->latest('users.id'),
        };
    }

    private function statusCounts(array $data): array
    {
        $base = $this->filteredQuery($data, ignoreStatus: true);

        return [
            'active' => (clone $base)->where('users.status', 'active')->count(),
            'inactive' => (clone $base)->where('users.status', '!=', 'active')->count(),
        ];
    }
}
