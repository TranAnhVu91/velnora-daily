<?php

namespace App\Services\Api;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Thống kê Dashboard Admin (Giai đoạn 2) — mọi số liệu tính trực tiếp từ DB.
 *
 * Định nghĩa doanh thu (thống nhất, xem docs/admin/phase-2-dashboard.md):
 *  - Chỉ ghi nhận đơn order_status delivered/completed (đã giao thành công).
 *    Đơn hủy/giao thất bại/trả hàng/chưa giao không tính, dù đã thanh toán.
 *  - Doanh thu gộp hàng hóa = subtotal - discount_total + tax_total.
 *    KHÔNG cộng shipping_fee (phí giao là tiền thu hộ đơn vị vận chuyển).
 *  - Doanh thu ròng = gộp - tổng refunds status=completed của chính các đơn đó
 *    (hoàn toàn phần/một phần đều trừ; refund pending/failed không trừ).
 *  - Không cộng theo payments nên nhiều giao dịch của một đơn không tính trùng.
 *  - Kỳ thống kê theo placed_at, múi giờ Asia/Ho_Chi_Minh (DB lưu UTC).
 */
class AdminDashboardService
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    /** Trạng thái đơn được ghi nhận doanh thu / tính đã bán. */
    public const REVENUE_STATUSES = ['delivered', 'completed'];

    public const ORDER_STATUSES = [
        'pending', 'confirmed', 'processing', 'shipping', 'delivered',
        'completed', 'cancelled', 'delivery_failed', 'returned',
    ];

    private const STATUS_LABELS = [
        'pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận',
        'processing' => 'Đang chuẩn bị', 'shipping' => 'Đang giao hàng',
        'delivered' => 'Đã giao', 'completed' => 'Hoàn tất',
        'cancelled' => 'Đã hủy', 'delivery_failed' => 'Giao thất bại',
        'returned' => 'Đã hoàn hàng',
    ];

    /**
     * Chuẩn hóa bộ lọc thời gian thành [fromUtc, toUtc, prevFromUtc, prevToUtc, meta].
     * Biên kỳ tính theo Asia/Ho_Chi_Minh rồi đổi sang UTC để truy vấn placed_at.
     */
    public function resolvePeriod(array $filters): array
    {
        $tz = self::TIMEZONE;
        $now = CarbonImmutable::now($tz);
        $preset = $filters['preset'] ?? '30d';

        [$from, $to] = match ($preset) {
            'today' => [$now->startOfDay(), $now->endOfDay()],
            '7d' => [$now->subDays(6)->startOfDay(), $now->endOfDay()],
            'month' => [$now->startOfMonth(), $now->endOfMonth()],
            'last_month' => [$now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth()],
            'year' => [$now->startOfYear(), $now->endOfYear()],
            'custom' => [
                CarbonImmutable::parse($filters['from'], $tz)->startOfDay(),
                CarbonImmutable::parse($filters['to'], $tz)->endOfDay(),
            ],
            default => [$now->subDays(29)->startOfDay(), $now->endOfDay()], // 30d
        };

        $seconds = $to->getTimestamp() - $from->getTimestamp() + 1;
        $prevTo = $from->subSecond();
        $prevFrom = $prevTo->subSeconds($seconds - 1);
        $days = (int) ceil($seconds / 86400);

        return [
            'from' => $from->utc(), 'to' => $to->utc(),
            'prev_from' => $prevFrom->utc(), 'prev_to' => $prevTo->utc(),
            'meta' => [
                'preset' => $preset,
                'timezone' => $tz,
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
                'previous_from' => $prevFrom->toDateString(),
                'previous_to' => $prevTo->toDateString(),
                'granularity' => $days > 62 ? 'month' : 'day',
            ],
        ];
    }

    public function overview(array $period, bool $revenueVisible): array
    {
        $revenue = $this->revenueTotals($period['from'], $period['to']);
        $prevRevenue = $this->revenueTotals($period['prev_from'], $period['prev_to']);
        $orders = $this->orderCount($period['from'], $period['to']);
        $prevOrders = $this->orderCount($period['prev_from'], $period['prev_to']);
        $newCustomers = $this->newCustomerCount($period['from'], $period['to']);
        $prevNewCustomers = $this->newCustomerCount($period['prev_from'], $period['prev_to']);

        return [
            'revenue_visible' => $revenueVisible,
            'cards' => [
                'revenue' => $revenueVisible ? [
                    'value' => $revenue['net'], 'gross' => $revenue['gross'],
                    'refunds' => $revenue['refunds'], 'orders' => $revenue['orders'],
                    'previous' => $prevRevenue['net'],
                    'change_pct' => $this->changePct($revenue['net'], $prevRevenue['net']),
                ] : null,
                'orders' => [
                    'value' => $orders, 'previous' => $prevOrders,
                    'change_pct' => $this->changePct($orders, $prevOrders),
                ],
                'customers' => [
                    'value' => $this->customerQuery()->count(),
                    'new_in_period' => $newCustomers,
                    'previous_new' => $prevNewCustomers,
                    'change_pct' => $this->changePct($newCustomers, $prevNewCustomers),
                ],
                'products' => [
                    'value' => DB::table('products')->whereNull('deleted_at')->count(),
                    'published' => DB::table('products')->whereNull('deleted_at')
                        ->where('status', 'active')
                        ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
                        ->count(),
                ],
                'processing_orders' => DB::table('orders')
                    ->whereIn('order_status', ['pending', 'confirmed', 'processing', 'shipping'])
                    ->count(),
                'low_stock_skus' => $this->lowStockCount(),
            ],
        ];
    }

    /** Doanh thu gộp/ròng + số đơn ghi nhận trong một khoảng placed_at (UTC). */
    public function revenueTotals($from, $to): array
    {
        $row = DB::table('orders')
            ->whereIn('order_status', self::REVENUE_STATUSES)
            ->whereBetween('placed_at', [$from, $to])
            ->selectRaw('COUNT(*) AS orders, COALESCE(SUM(subtotal - discount_total + tax_total),0) AS gross')
            ->first();

        $refunds = (float) DB::table('refunds')
            ->join('orders', 'orders.id', '=', 'refunds.order_id')
            ->where('refunds.status', 'completed')
            ->whereIn('orders.order_status', self::REVENUE_STATUSES)
            ->whereBetween('orders.placed_at', [$from, $to])
            ->sum('refunds.amount');

        $gross = (float) $row->gross;

        return [
            'orders' => (int) $row->orders,
            'gross' => round($gross, 2),
            'refunds' => round($refunds, 2),
            'net' => round($gross - $refunds, 2),
        ];
    }

    /** Chuỗi doanh thu ròng theo ngày/tháng (Asia/Ho_Chi_Minh), lấp 0 cho kỳ trống. */
    public function revenueSeries(array $period): array
    {
        $granularity = $period['meta']['granularity'];
        $bucket = $this->bucketExpression('orders.placed_at', $granularity);

        $gross = DB::table('orders')
            ->whereIn('order_status', self::REVENUE_STATUSES)
            ->whereBetween('placed_at', [$period['from'], $period['to']])
            ->selectRaw("$bucket AS bucket, COUNT(*) AS orders, COALESCE(SUM(subtotal - discount_total + tax_total),0) AS gross")
            ->groupBy('bucket')->pluck('gross', 'bucket');
        $orderCounts = DB::table('orders')
            ->whereIn('order_status', self::REVENUE_STATUSES)
            ->whereBetween('placed_at', [$period['from'], $period['to']])
            ->selectRaw("$bucket AS bucket, COUNT(*) AS c")
            ->groupBy('bucket')->pluck('c', 'bucket');
        $refunds = DB::table('refunds')
            ->join('orders', 'orders.id', '=', 'refunds.order_id')
            ->where('refunds.status', 'completed')
            ->whereIn('orders.order_status', self::REVENUE_STATUSES)
            ->whereBetween('orders.placed_at', [$period['from'], $period['to']])
            ->selectRaw("$bucket AS bucket, COALESCE(SUM(refunds.amount),0) AS total")
            ->groupBy('bucket')->pluck('total', 'bucket');

        $series = [];
        $cursor = CarbonImmutable::parse($period['meta']['from'], self::TIMEZONE);
        $end = CarbonImmutable::parse($period['meta']['to'], self::TIMEZONE);
        if ($granularity === 'month') {
            $cursor = $cursor->startOfMonth();
            $end = $end->startOfMonth();
        }
        while ($cursor->lte($end)) {
            $key = $granularity === 'month' ? $cursor->format('Y-m') : $cursor->toDateString();
            $g = (float) ($gross[$key] ?? 0);
            $r = (float) ($refunds[$key] ?? 0);
            $series[] = [
                'label' => $key,
                'orders' => (int) ($orderCounts[$key] ?? 0),
                'gross' => round($g, 2),
                'refunds' => round($r, 2),
                'net' => round($g - $r, 2),
            ];
            $cursor = $granularity === 'month' ? $cursor->addMonth() : $cursor->addDay();
        }

        $current = $this->revenueTotals($period['from'], $period['to']);
        $previous = $this->revenueTotals($period['prev_from'], $period['prev_to']);

        return [
            'granularity' => $granularity,
            'series' => $series,
            'total' => $current,
            'previous_total' => $previous,
            'change_pct' => $this->changePct($current['net'], $previous['net']),
        ];
    }

    public function orderBreakdown(array $period): array
    {
        $counts = DB::table('orders')
            ->whereBetween('placed_at', [$period['from'], $period['to']])
            ->selectRaw('order_status, COUNT(*) AS c')
            ->groupBy('order_status')->pluck('c', 'order_status');
        $total = (int) $counts->sum();

        $statuses = [];
        foreach (self::ORDER_STATUSES as $status) {
            $count = (int) ($counts[$status] ?? 0);
            $statuses[] = [
                'status' => $status,
                'label' => self::STATUS_LABELS[$status],
                'count' => $count,
                'pct' => $total > 0 ? round($count / $total * 100, 1) : 0.0,
            ];
        }
        // Trạng thái lạ trong DB (nếu có) vẫn hiển thị, không giấu dữ liệu.
        foreach ($counts as $status => $count) {
            if (! in_array($status, self::ORDER_STATUSES, true)) {
                $statuses[] = ['status' => $status, 'label' => $status, 'count' => (int) $count,
                    'pct' => $total > 0 ? round((int) $count / $total * 100, 1) : 0.0];
            }
        }

        return ['total' => $total, 'statuses' => $statuses];
    }

    public function customerStats(array $period, bool $revenueVisible): array
    {
        $total = $this->customerQuery()->count();
        $new = $this->newCustomerCount($period['from'], $period['to']);

        // Đã từng mua: có ít nhất một đơn không hủy (kể cả khách vãng lai không tính ở đây).
        $purchased = $this->customerQuery()
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled'))
            ->count();

        // Quay lại: có đơn không hủy trong kỳ VÀ ít nhất một đơn không hủy trước kỳ.
        $returning = $this->customerQuery()
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->whereBetween('orders.placed_at', [$period['from'], $period['to']]))
            ->whereExists(fn ($q) => $q->select(DB::raw(1))->from('orders')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.order_status', '!=', 'cancelled')
                ->where('orders.placed_at', '<', $period['from']))
            ->count();

        $top = [];
        if ($revenueVisible) {
            $top = DB::table('orders')
                ->join('users', 'users.id', '=', 'orders.user_id')
                ->leftJoin(DB::raw('(SELECT order_id, SUM(amount) AS refunded FROM refunds WHERE status = \'completed\' GROUP BY order_id) AS rf'),
                    'rf.order_id', '=', 'orders.id')
                ->whereIn('orders.order_status', self::REVENUE_STATUSES)
                ->whereBetween('orders.placed_at', [$period['from'], $period['to']])
                ->groupBy('users.id', 'users.name', 'users.email')
                ->selectRaw('users.id, users.name, users.email, COUNT(DISTINCT orders.id) AS orders, COALESCE(SUM(orders.subtotal - orders.discount_total + orders.tax_total - COALESCE(rf.refunded,0)),0) AS spent')
                ->orderByDesc('spent')->limit(5)->get()
                ->map(fn ($r) => [
                    'id' => (int) $r->id, 'name' => $r->name, 'email' => $r->email,
                    'orders' => (int) $r->orders, 'spent' => round((float) $r->spent, 2),
                ])->all();
        }

        return [
            'total' => $total,
            'new_in_period' => $new,
            'returning_in_period' => $returning,
            'purchased' => $purchased,
            'not_purchased' => max(0, $total - $purchased),
            'repeat_rate_pct' => $purchased > 0 ? round($returning / $purchased * 100, 1) : 0.0,
            'top_customers' => $top,
        ];
    }

    /** Top sản phẩm theo số lượng đã bán thật (chỉ đơn đã giao/hoàn tất). */
    public function topProducts(array $period, int $limit, bool $revenueVisible): array
    {
        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.order_status', self::REVENUE_STATUSES)
            ->whereBetween('orders.placed_at', [$period['from'], $period['to']])
            ->groupBy('order_items.product_id', 'order_items.product_name_snapshot')
            ->selectRaw('order_items.product_id, order_items.product_name_snapshot AS name, SUM(order_items.quantity) AS quantity, COUNT(DISTINCT orders.id) AS orders, COALESCE(SUM(order_items.line_total),0) AS revenue')
            ->orderByDesc('quantity')->orderByDesc('revenue')
            ->limit($limit)->get();

        $productIds = $rows->pluck('product_id')->filter()->all();
        $images = $productIds ? DB::table('product_images')
            ->whereIn('product_id', $productIds)
            ->orderByDesc('is_primary')->orderBy('sort_order')
            ->get(['product_id', 'image_path'])
            ->groupBy('product_id')->map(fn ($g) => $g->first()->image_path) : collect();
        $stock = $productIds ? DB::table('inventory')
            ->join('product_variants', 'product_variants.id', '=', 'inventory.product_variant_id')
            ->whereIn('product_variants.product_id', $productIds)
            ->whereNull('product_variants.deleted_at')
            ->groupBy('product_variants.product_id')
            ->selectRaw('product_variants.product_id, COALESCE(SUM(inventory.quantity_available),0) AS available')
            ->pluck('available', 'product_id') : collect();
        $skus = $productIds ? DB::table('products')->whereIn('id', $productIds)->pluck('sku', 'id') : collect();

        return $rows->map(fn ($r) => [
            'product_id' => $r->product_id ? (int) $r->product_id : null,
            'name' => $r->name,
            'sku' => $r->product_id ? ($skus[$r->product_id] ?? null) : null,
            'image' => $r->product_id ? ($images[$r->product_id] ?? null) : null,
            'quantity_sold' => (int) $r->quantity,
            'orders' => (int) $r->orders,
            'revenue' => $revenueVisible ? round((float) $r->revenue, 2) : null,
            'stock_available' => $r->product_id ? (int) ($stock[$r->product_id] ?? 0) : null,
        ])->all();
    }

    /** SKU sắp hết: tổng available các kho <= tổng ngưỡng cảnh báo (hoặc = 0). */
    public function lowStock(int $limit): array
    {
        $rows = $this->lowStockQuery()
            ->orderBy('available')->orderBy('product_variants.sku')
            ->limit($limit)->get();

        $variantIds = $rows->pluck('variant_id')->all();
        $images = $variantIds ? DB::table('product_images')
            ->whereIn('product_id', $rows->pluck('product_id')->unique()->all())
            ->orderByDesc('is_primary')->orderBy('sort_order')
            ->get(['product_id', 'image_path'])
            ->groupBy('product_id')->map(fn ($g) => $g->first()->image_path) : collect();

        return [
            'total' => $this->lowStockCount(),
            'items' => $rows->map(fn ($r) => [
                'variant_id' => (int) $r->variant_id,
                'product_id' => (int) $r->product_id,
                'name' => $r->product_name,
                'sku' => $r->sku,
                'color' => $r->color_name,
                'size' => $r->size_name,
                'image' => $images[$r->product_id] ?? null,
                'on_hand' => (int) $r->on_hand,
                'reserved' => (int) $r->reserved,
                'available' => (int) $r->available,
                'reorder_point' => (int) $r->reorder_point,
                'status' => (int) $r->available <= 0 ? 'out_of_stock' : 'low_stock',
            ])->all(),
        ];
    }

    public function recentOrders(array $period, int $limit = 10): array
    {
        return DB::table('orders')
            ->leftJoin('payment_methods', 'payment_methods.id', '=', 'orders.payment_method_id')
            ->whereBetween('orders.placed_at', [$period['from'], $period['to']])
            ->orderByDesc('orders.placed_at')->orderByDesc('orders.id')
            ->limit($limit)
            ->selectRaw('orders.id, orders.order_number, orders.customer_name, orders.placed_at, orders.grand_total, orders.order_status, orders.payment_status, payment_methods.name AS payment_method, (SELECT COALESCE(SUM(quantity),0) FROM order_items WHERE order_items.order_id = orders.id) AS items_count')
            ->get()
            ->map(fn ($r) => [
                'id' => (int) $r->id,
                'order_number' => $r->order_number,
                'customer_name' => $r->customer_name,
                'placed_at' => $r->placed_at
                    ? CarbonImmutable::parse($r->placed_at, 'UTC')->setTimezone(self::TIMEZONE)->toIso8601String()
                    : null,
                'items_count' => (int) $r->items_count,
                'grand_total' => round((float) $r->grand_total, 2),
                'order_status' => $r->order_status,
                'order_status_label' => self::STATUS_LABELS[$r->order_status] ?? $r->order_status,
                'payment_status' => $r->payment_status,
                'payment_method' => $r->payment_method,
            ])->all();
    }

    private function lowStockQuery()
    {
        return DB::table('inventory')
            ->join('product_variants', 'product_variants.id', '=', 'inventory.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->leftJoin('colors', 'colors.id', '=', 'product_variants.color_id')
            ->leftJoin('sizes', 'sizes.id', '=', 'product_variants.size_id')
            ->whereNull('product_variants.deleted_at')
            ->whereNull('products.deleted_at')
            ->groupBy('product_variants.id', 'products.id', 'products.name', 'product_variants.sku', 'colors.name', 'sizes.name')
            ->selectRaw('product_variants.id AS variant_id, products.id AS product_id, products.name AS product_name, product_variants.sku, colors.name AS color_name, sizes.name AS size_name, COALESCE(SUM(inventory.quantity_on_hand),0) AS on_hand, COALESCE(SUM(inventory.quantity_reserved),0) AS reserved, COALESCE(SUM(inventory.quantity_available),0) AS available, COALESCE(SUM(inventory.reorder_point),0) AS reorder_point')
            ->havingRaw('available <= 0 OR (reorder_point > 0 AND available <= reorder_point)');
    }

    private function lowStockCount(): int
    {
        // count() trực tiếp trên query GROUP BY/HAVING trả sai; bọc subquery.
        return DB::query()->fromSub($this->lowStockQuery(), 'low')->count();
    }

    private function customerQuery()
    {
        return DB::table('users')
            ->whereNull('users.deleted_at')
            ->whereExists(fn ($q) => $q->select(DB::raw(1))
                ->from('model_has_roles')
                ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
                ->whereColumn('model_has_roles.model_id', 'users.id')
                ->where('model_has_roles.model_type', 'App\\Models\\User')
                ->where('roles.name', 'Customer'));
    }

    private function orderCount($from, $to): int
    {
        return DB::table('orders')->whereBetween('placed_at', [$from, $to])->count();
    }

    private function newCustomerCount($from, $to): int
    {
        return $this->customerQuery()->whereBetween('users.created_at', [$from, $to])->count();
    }

    private function changePct(float|int $current, float|int $previous): ?float
    {
        if ((float) $previous === 0.0) {
            return (float) $current === 0.0 ? 0.0 : null;
        }

        return round(($current - $previous) / abs($previous) * 100, 1);
    }

    /** Biểu thức bucket ngày/tháng theo Asia/Ho_Chi_Minh (+07:00, không DST). */
    private function bucketExpression(string $column, string $granularity): string
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $format = $granularity === 'month' ? '%Y-%m' : '%Y-%m-%d';

            return "strftime('$format', $column, '+7 hours')";
        }
        $format = $granularity === 'month' ? '%Y-%m' : '%Y-%m-%d';

        return "DATE_FORMAT(CONVERT_TZ($column, '+00:00', '+07:00'), '$format')";
    }
}
