<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\DashboardFilterRequest;
use App\Services\Api\AdminDashboardService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Dashboard Admin (Giai đoạn 2): thống kê dữ liệu thật từ MySQL.
 * Mọi endpoint yêu cầu auth:sanctum + active.user + admin.access (dashboard.view).
 * Số liệu doanh thu chỉ trả khi có thêm dashboard.view_revenue; thiếu quyền
 * thì trường doanh thu là null (endpoint revenue riêng trả 403).
 * Cache ngắn 30 giây theo bộ lọc + quyền doanh thu; hết hạn tự tính lại.
 */
class DashboardController extends Controller
{
    public function __construct(private readonly AdminDashboardService $dashboard) {}

    /** Toàn bộ Dashboard trong một request cho giao diện /admin. */
    public function index(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'all', function (array $period, bool $revenueVisible) use ($request) {
            return [
                'period' => $period['meta'],
                'overview' => $this->dashboard->overview($period, $revenueVisible),
                'revenue' => $revenueVisible ? $this->dashboard->revenueSeries($period) : null,
                'orders' => $this->dashboard->orderBreakdown($period),
                'customers' => $this->dashboard->customerStats($period, $revenueVisible),
                'top_products' => $this->dashboard->topProducts($period, (int) $request->input('top_limit', 5), $revenueVisible),
                'low_stock' => $this->dashboard->lowStock((int) $request->input('low_stock_limit', 10)),
                'recent_orders' => $this->dashboard->recentOrders($period, (int) $request->input('recent_limit', 10)),
                'generated_at' => now()->toIso8601String(),
            ];
        });
    }

    public function overview(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'overview', fn (array $period, bool $rv) => [
            'period' => $period['meta'],
            ...$this->dashboard->overview($period, $rv),
        ]);
    }

    public function revenue(DashboardFilterRequest $request): JsonResponse
    {
        if (! $request->user()->hasPermissionTo('dashboard.view_revenue')) {
            return ApiResponse::error('Bạn không có quyền xem doanh thu.', 403);
        }

        return $this->respond($request, 'revenue', fn (array $period) => [
            'period' => $period['meta'],
            ...$this->dashboard->revenueSeries($period),
        ]);
    }

    public function orders(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'orders', fn (array $period) => [
            'period' => $period['meta'],
            ...$this->dashboard->orderBreakdown($period),
        ]);
    }

    public function customers(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'customers', fn (array $period, bool $rv) => [
            'period' => $period['meta'],
            ...$this->dashboard->customerStats($period, $rv),
        ]);
    }

    public function topProducts(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'top-products', fn (array $period, bool $rv) => [
            'period' => $period['meta'],
            'items' => $this->dashboard->topProducts($period, (int) $request->input('top_limit', 5), $rv),
        ]);
    }

    public function lowStock(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'low-stock', fn () => $this->dashboard->lowStock(
            (int) $request->input('low_stock_limit', 10)
        ));
    }

    public function recentOrders(DashboardFilterRequest $request): JsonResponse
    {
        return $this->respond($request, 'recent-orders', fn (array $period) => [
            'period' => $period['meta'],
            'items' => $this->dashboard->recentOrders($period, (int) $request->input('recent_limit', 10)),
        ]);
    }

    private function respond(DashboardFilterRequest $request, string $section, callable $build): JsonResponse
    {
        $revenueVisible = $request->user()->hasPermissionTo('dashboard.view_revenue');
        $filters = $request->validated();
        $key = 'admin-dashboard:'.$section.':'.md5(json_encode($filters).'|'.($revenueVisible ? 'rev' : 'norev'));

        $data = Cache::remember($key, now()->addSeconds(30), function () use ($filters, $revenueVisible, $build) {
            $period = $this->dashboard->resolvePeriod($filters);

            return $build($period, $revenueVisible);
        });

        return ApiResponse::success($data, 'Thống kê Dashboard.');
    }
}
