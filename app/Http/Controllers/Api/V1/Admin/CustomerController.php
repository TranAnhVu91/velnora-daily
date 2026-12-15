<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Api\V1\Admin\Concerns\AuditsAdminActions;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminCustomerIndexRequest;
use App\Http\Requests\Api\V1\Admin\CustomerNoteRequest;
use App\Http\Requests\Api\V1\Admin\UpdateCustomerRequest;
use App\Http\Resources\Api\V1\AdminCustomerResource;
use App\Models\ActivityLog;
use App\Models\CustomerProfile;
use App\Models\User;
use App\Models\WishlistItem;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Quản trị khách hàng (Giai đoạn 7). Chỉ tài khoản role Customer;
 * nhân sự không xuất hiện và không thao tác được qua mục này (404).
 *
 * total_spent = chi tiêu ròng hàng hóa của đơn delivered/completed
 * (subtotal - discount_total + tax_total) trừ hoàn tiền completed của
 * chính các đơn đó — cùng định nghĩa doanh thu ròng Dashboard,
 * không cộng phí giao (khác tổng grand_total ở trang tài khoản khách).
 */
class CustomerController extends Controller
{
    use AuditsAdminActions;

    private const REVENUE_STATUSES = ['delivered', 'completed'];

    private const PROCESSING_STATUSES = ['pending', 'confirmed', 'processing', 'shipping'];

    public function index(AdminCustomerIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAnyCustomer', User::class);
        $data = $request->validated();

        $customers = $this->filteredQuery($data)
            ->paginate($data['per_page'] ?? 20);

        return ApiResponse::success(
            AdminCustomerResource::collection($customers),
            'Lấy danh sách khách hàng thành công.',
            200,
            ['status_counts' => $this->statusCounts($data)]
        );
    }

    /** Thống kê khách hàng nhất quán định nghĩa Dashboard (kỳ 30 ngày gần nhất). */
    public function stats(): JsonResponse
    {
        Gate::authorize('viewAnyCustomer', User::class);

        $from = now()->subDays(30);
        $base = fn () => User::query()->whereHas('roles', fn ($q) => $q->where('roles.name', 'Customer'));

        $total = $base()->count();
        $purchased = $base()
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled'))
            ->count();
        $returning = $base()
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('orders.placed_at', '>=', $from))
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('orders.placed_at', '<', $from))
            ->count();

        $top = $this->withAggregates($base())
            ->orderByDesc('total_spent')->limit(5)->get()
            ->filter(fn ($c) => (float) $c->total_spent > 0)
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'email' => $c->email,
                'orders' => (int) $c->delivered_orders_count,
                'spent' => round((float) $c->total_spent, 2),
            ])->values()->all();

        return ApiResponse::success([
            'total' => $total,
            'active' => $base()->where('status', 'active')->count(),
            'locked' => $base()->where('status', '!=', 'active')->count(),
            'email_verified' => $base()->whereNotNull('email_verified_at')->count(),
            'new_30d' => $base()->where('created_at', '>=', $from)->count(),
            'returning_30d' => $returning,
            'purchased' => $purchased,
            'not_purchased' => max(0, $total - $purchased),
            'repeat_rate_pct' => $purchased > 0 ? round($returning / $purchased * 100, 1) : 0.0,
            'top_customers' => $top,
        ], 'Lấy thống kê khách hàng thành công.');
    }

    public function export(AdminCustomerIndexRequest $request): StreamedResponse
    {
        Gate::authorize('viewAnyCustomer', User::class);
        $data = $request->validated();
        $rows = $this->filteredQuery($data)->limit(5000)->get();

        $escape = function ($value): string {
            $value = (string) ($value ?? '');
            // Chống CSV formula injection khi mở bằng Excel/Sheets.
            if ($value !== '' && str_contains('=+-@', $value[0])) {
                $value = "'".$value;
            }

            return $value;
        };

        return response()->streamDownload(function () use ($rows, $escape) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng tiếng Việt.
            fputcsv($out, ['ID', 'Họ tên', 'Email', 'Số điện thoại', 'Trạng thái', 'Xác minh email',
                'Số đơn', 'Đơn đã giao', 'Tổng chi tiêu ròng (VNĐ)', 'Đơn gần nhất', 'Ngày đăng ký']);
            foreach ($rows as $c) {
                fputcsv($out, array_map($escape, [
                    $c->id, $c->name, $c->email, $c->phone,
                    $c->deleted_at ? 'Đã xóa' : ($c->status === 'active' ? 'Đang hoạt động' : 'Đã khóa'),
                    $c->email_verified_at ? 'Đã xác minh' : 'Chưa xác minh',
                    (int) $c->orders_count, (int) $c->delivered_orders_count,
                    number_format((float) $c->total_spent, 2, '.', ''),
                    $c->last_order_number, $c->created_at?->format('Y-m-d H:i:s'),
                ]));
            }
            fclose($out);
        }, 'velnora-customers-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(int $customer): JsonResponse
    {
        Gate::authorize('viewCustomer', User::class);
        $record = $this->findCustomer($customer, withTrashed: true);
        $this->loadDetail($record);

        return ApiResponse::success(
            (new AdminCustomerResource($record))->resolve(),
            'Lấy chi tiết khách hàng thành công.'
        );
    }

    public function update(UpdateCustomerRequest $request, int $customer): JsonResponse
    {
        Gate::authorize('updateCustomer', User::class);
        $record = $this->findCustomer($customer);
        $data = $request->validated();

        $old = [
            'name' => $record->name, 'email' => $record->email, 'phone' => $record->phone,
            'first_name' => $record->profile?->first_name, 'last_name' => $record->profile?->last_name,
            'date_of_birth' => $record->profile?->date_of_birth?->format('Y-m-d'),
            'gender' => $record->profile?->gender,
        ];

        DB::transaction(function () use ($record, $data) {
            $userData = array_intersect_key($data, array_flip(['name', 'email', 'phone']));
            if ($userData !== []) {
                // Đổi email/phone thì trạng thái xác minh cũ không còn đúng.
                if (array_key_exists('email', $userData) && $userData['email'] !== $record->email) {
                    $record->forceFill(['email_verified_at' => null]);
                }
                if (array_key_exists('phone', $userData) && $userData['phone'] !== $record->phone) {
                    $record->forceFill(['phone_verified_at' => null]);
                }
                $record->fill($userData)->save();
            }
            $profileData = array_intersect_key($data, array_flip(['first_name', 'last_name', 'date_of_birth', 'gender']));
            if ($profileData !== []) {
                CustomerProfile::updateOrCreate(['user_id' => $record->id], $profileData);
            }
        });

        $record = $this->findCustomer($record->id);
        $new = [
            'name' => $record->name, 'email' => $record->email, 'phone' => $record->phone,
            'first_name' => $record->profile?->first_name, 'last_name' => $record->profile?->last_name,
            'date_of_birth' => $record->profile?->date_of_birth?->format('Y-m-d'),
            'gender' => $record->profile?->gender,
        ];
        $this->audit($request, 'customers.updated', $record, $old, $new);
        $this->loadDetail($record);

        return ApiResponse::success(
            (new AdminCustomerResource($record))->resolve(),
            'Đã cập nhật thông tin khách hàng.'
        );
    }

    /** Khóa tài khoản: status=inactive + thu hồi mọi token đăng nhập. */
    public function lock(Request $request, int $customer): JsonResponse
    {
        Gate::authorize('updateCustomer', User::class);
        $record = $this->findCustomer($customer);
        if ($record->status !== 'active') {
            throw ValidationException::withMessages(['status' => ['Tài khoản khách hàng đã bị khóa trước đó.']]);
        }

        $revoked = DB::transaction(function () use ($record) {
            $record->forceFill(['status' => 'inactive'])->save();

            return $record->tokens()->delete();
        });
        $this->audit($request, 'customers.locked', $record,
            ['status' => 'active'], ['status' => 'inactive', 'revoked_tokens' => $revoked]);
        $record = $this->findCustomer($record->id, withTrashed: true);
        $this->loadDetail($record);

        return ApiResponse::success(
            (new AdminCustomerResource($record))->resolve(),
            'Đã khóa tài khoản khách hàng và thu hồi mọi phiên đăng nhập.'
        );
    }

    public function unlock(Request $request, int $customer): JsonResponse
    {
        Gate::authorize('updateCustomer', User::class);
        $record = $this->findCustomer($customer);
        if ($record->status === 'active') {
            throw ValidationException::withMessages(['status' => ['Tài khoản khách hàng đang hoạt động, không cần mở khóa.']]);
        }

        $record->forceFill(['status' => 'active'])->save();
        $this->audit($request, 'customers.unlocked', $record,
            ['status' => 'inactive'], ['status' => 'active']);
        $record = $this->findCustomer($record->id, withTrashed: true);
        $this->loadDetail($record);

        return ApiResponse::success(
            (new AdminCustomerResource($record))->resolve(),
            'Đã mở khóa tài khoản khách hàng.'
        );
    }

    public function destroy(Request $request, int $customer): JsonResponse
    {
        Gate::authorize('deleteCustomer', User::class);
        $record = $this->findCustomer($customer);

        $processing = $record->orders()
            ->whereIn('order_status', self::PROCESSING_STATUSES)->count();
        if ($processing > 0) {
            throw ValidationException::withMessages([
                'customer' => ["Không thể xóa khách hàng còn {$processing} đơn đang xử lý. Hãy hoàn tất hoặc hủy các đơn đó trước."],
            ]);
        }

        DB::transaction(function () use ($record) {
            $record->tokens()->delete();
            $record->delete();
        });
        $this->audit($request, 'customers.deleted', $record,
            ['status' => $record->status], ['deleted' => true]);

        return ApiResponse::success(null, 'Đã xóa mềm tài khoản khách hàng.');
    }

    public function restore(Request $request, int $customer): JsonResponse
    {
        Gate::authorize('restoreCustomer', User::class);
        $record = $this->findCustomer($customer, withTrashed: true);
        if (! $record->trashed()) {
            throw ValidationException::withMessages(['customer' => ['Tài khoản khách hàng chưa bị xóa.']]);
        }

        $record->restore();
        $this->audit($request, 'customers.restored', $record,
            ['deleted' => true], ['deleted' => false, 'status' => $record->status]);
        $record = $this->findCustomer($record->id, withTrashed: true);
        $this->loadDetail($record);

        return ApiResponse::success(
            (new AdminCustomerResource($record))->resolve(),
            'Đã khôi phục tài khoản khách hàng.'
        );
    }

    /**
     * Gửi liên kết đặt lại mật khẩu qua Password broker hiện có.
     * Không trả token/mật khẩu; dev MAIL_MAILER=log chỉ ghi log, chưa gửi thật.
     */
    public function sendPasswordReset(Request $request, int $customer): JsonResponse
    {
        Gate::authorize('updateCustomer', User::class);
        $record = $this->findCustomer($customer);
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

        $this->audit($request, 'customers.password_reset_sent', $record,
            null, ['email' => $record->email]);

        return ApiResponse::success(null,
            'Đã yêu cầu gửi liên kết đặt lại mật khẩu tới email của khách hàng. '
            .'Lưu ý: môi trường phát triển dùng MAIL_MAILER=log nên email chỉ ghi vào log, chưa gửi thật.');
    }

    /** Ghi chú nội bộ lưu activity_logs (schema không có bảng ghi chú khách). */
    public function storeNote(CustomerNoteRequest $request, int $customer): JsonResponse
    {
        Gate::authorize('updateCustomer', User::class);
        $record = $this->findCustomer($customer, withTrashed: true);
        $note = trim($request->validated()['note']);

        $log = ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => 'customers.note',
            'subject_type' => User::class,
            'subject_id' => $record->id,
            'old_values' => null,
            'new_values' => ['note' => $note],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent() ? mb_substr($request->userAgent(), 0, 512) : null,
        ]);
        $log->load('user:id,name');

        return ApiResponse::success([
            'id' => $log->id,
            'note' => $note,
            'created_by' => $log->user?->name,
            'created_at' => $log->created_at?->toIso8601String(),
        ], 'Đã thêm ghi chú nội bộ.', 201);
    }

    /** Chỉ khách hàng (role Customer); nhân sự/không tồn tại => 404. */
    private function findCustomer(int $id, bool $withTrashed = false): User
    {
        $query = User::query()
            ->whereHas('roles', fn ($q) => $q->where('roles.name', 'Customer'))
            ->with('profile');
        if ($withTrashed) {
            $query->withTrashed();
        }

        return $this->withAggregates($query)->findOrFail($id);
    }

    private function loadDetail(User $record): void
    {
        $record->load([
            'profile',
            'addresses' => fn ($q) => $q->orderByDesc('is_default')->latest('id'),
            'orders' => fn ($q) => $q->withCount('items')->latest('placed_at')->latest('id')->limit(50),
            'reviews' => fn ($q) => $q->with('product:id,name')->latest('id')->limit(50),
        ]);
        $record->setRelation('wishlistItems', WishlistItem::query()
            ->whereHas('wishlist', fn ($q) => $q->where('user_id', $record->id))
            ->with(['product' => fn ($q) => $q->withTrashed()->with('primaryImage')])
            ->latest('id')->limit(50)->get());
        $record->setRelation('adminNotes', ActivityLog::query()
            ->where('action', 'customers.note')
            ->where('subject_type', User::class)
            ->where('subject_id', $record->id)
            ->with('user:id,name')
            ->latest('id')->limit(50)->get());
    }

    private function filteredQuery(array $data): Builder
    {
        $query = User::query()
            ->whereHas('roles', fn ($q) => $q->where('roles.name', 'Customer'))
            ->with('profile');

        if (($data['trashed'] ?? null) === 'only') {
            $query->onlyTrashed();
        } elseif (($data['trashed'] ?? null) === 'with') {
            $query->withTrashed();
        }
        if (! empty($data['keyword'])) {
            // Collation utf8mb4_unicode_ci: LIKE khớp phần lớn tiếng Việt không dấu.
            $keyword = '%'.addcslashes(trim($data['keyword']), '%_\\').'%';
            $query->where(fn ($q) => $q->where('users.name', 'like', $keyword)
                ->orWhere('users.email', 'like', $keyword)
                ->orWhere('users.phone', 'like', $keyword));
        }
        if (! empty($data['status'])) {
            $data['status'] === 'active'
                ? $query->where('users.status', 'active')
                : $query->where('users.status', '!=', 'active');
        }
        if (! empty($data['email_verified'])) {
            $data['email_verified'] === 'yes'
                ? $query->whereNotNull('users.email_verified_at')
                : $query->whereNull('users.email_verified_at');
        }
        if (! empty($data['purchased'])) {
            $exists = fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled');
            $data['purchased'] === 'yes'
                ? $query->whereExists($exists)
                : $query->whereNotExists($exists);
        }
        if (! empty($data['from'])) {
            $query->whereDate('users.created_at', '>=', $data['from']);
        }
        if (! empty($data['to'])) {
            $query->whereDate('users.created_at', '<=', $data['to']);
        }

        $this->withAggregates($query);

        match ($data['sort'] ?? 'newest') {
            'oldest' => $query->oldest('users.id'),
            'name_asc' => $query->orderBy('users.name')->orderBy('users.id'),
            'spent_desc' => $query->orderByDesc('total_spent')->latest('users.id'),
            'spent_asc' => $query->orderBy('total_spent')->latest('users.id'),
            'orders_desc' => $query->orderByDesc('orders_count')->latest('users.id'),
            'last_order_desc' => $query->orderByRaw('last_order_at IS NULL, last_order_at DESC')->latest('users.id'),
            default => $query->latest('users.id'),
        };

        return $query;
    }

    /** Đếm theo trạng thái áp mọi bộ lọc trừ chính trạng thái (cho tab). */
    private function statusCounts(array $data): array
    {
        unset($data['status'], $data['sort'], $data['per_page'], $data['page']);
        $base = $this->filteredQuery($data);

        return [
            'active' => (clone $base)->where('users.status', 'active')->count(),
            'inactive' => (clone $base)->where('users.status', '!=', 'active')->count(),
        ];
    }

    /** Aggregate đơn/chi tiêu bằng subquery, không N+1. */
    private function withAggregates(Builder $query): Builder
    {
        $statuses = "'".implode("','", self::REVENUE_STATUSES)."'";

        return $query->addSelect('users.*')
            ->selectSub(
                DB::table('orders')->selectRaw('COUNT(*)')->whereColumn('orders.user_id', 'users.id'),
                'orders_count'
            )
            ->selectSub(
                DB::table('orders')->selectRaw('COUNT(*)')->whereColumn('orders.user_id', 'users.id')
                    ->whereIn('orders.order_status', self::REVENUE_STATUSES),
                'delivered_orders_count'
            )
            ->selectSub(
                DB::table('orders')
                    ->selectRaw("COALESCE(SUM(orders.subtotal - orders.discount_total + orders.tax_total), 0)
                        - COALESCE((SELECT SUM(r.amount) FROM refunds r
                            JOIN orders o2 ON o2.id = r.order_id
                            WHERE o2.user_id = users.id AND r.status = 'completed'
                            AND o2.order_status IN ({$statuses})), 0)")
                    ->whereColumn('orders.user_id', 'users.id')
                    ->whereIn('orders.order_status', self::REVENUE_STATUSES),
                'total_spent'
            )
            ->selectSub(
                DB::table('orders')->selectRaw('MAX(placed_at)')->whereColumn('orders.user_id', 'users.id'),
                'last_order_at'
            )
            ->selectSub(
                DB::table('orders')->select('order_number')->whereColumn('orders.user_id', 'users.id')
                    ->orderByDesc('placed_at')->orderByDesc('id')->limit(1),
                'last_order_number'
            );
    }
}
