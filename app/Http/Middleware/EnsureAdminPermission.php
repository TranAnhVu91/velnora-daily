<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kiểm tra quyền Admin TRƯỚC Form Request validation (BUG-QA5-001):
 * nhân viên ngoài quyền nhận 403 kể cả khi payload không hợp lệ, thay vì
 * 422 lộ chi tiết validation. Đây là lớp chặn sớm theo route; Policy/Gate
 * trong controller vẫn là lớp kiểm tra cuối cùng theo từng bản ghi.
 * Route không nằm trong bản đồ (vd hồ sơ/thông báo dùng dashboard.view)
 * được xử lý riêng; route lạ để router trả 404 như cũ.
 */
class EnsureAdminPermission
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request); // auth:sanctum phía trước đã trả 401.
        }

        $permissions = $this->requiredPermissions($request);
        if ($permissions === null) {
            return $next($request);
        }

        // Báo cáo doanh thu cần CẢ reports.view và dashboard.view_revenue (controller kiểm tra cả hai).
        if (preg_match('#^api/v1/admin/reports/revenue(/export)?$#', $request->path())) {
            return $user->hasPermissionTo('reports.view') && $user->hasPermissionTo('dashboard.view_revenue')
                ? $next($request)
                : ApiResponse::error('Bạn không có quyền thực hiện thao tác này.', 403);
        }
        // Tạo sản phẩm kèm biến thể cần thêm products.manage_variants (controller kiểm tra sau validation).
        if ($request->isMethod('POST') && $request->path() === 'api/v1/admin/products'
            && $request->has('variants') && ! $user->hasPermissionTo('products.manage_variants')) {
            return ApiResponse::error('Bạn không có quyền thực hiện thao tác này.', 403);
        }

        foreach ($permissions as $permission) {
            if ($user->hasPermissionTo($permission)) {
                return $next($request);
            }
        }

        return ApiResponse::error('Bạn không có quyền thực hiện thao tác này.', 403);
    }

    /** @return string[]|null Danh sách quyền (chỉ cần một), null = không chặn ở lớp này. */
    private function requiredPermissions(Request $request): ?array
    {
        $method = $request->method();
        $write = ! in_array($method, ['GET', 'HEAD', 'OPTIONS'], true);
        // Bỏ tiền tố api/v1/admin/ để khớp mẫu ngắn gọn.
        $path = preg_replace('#^api/v1/admin/?#', '', $request->path()) ?? '';

        // Dashboard + hồ sơ + thông báo: nhân sự có dashboard.view.
        if (str_starts_with($path, 'dashboard')) {
            return $path === 'dashboard/revenue' ? ['dashboard.view_revenue'] : ['dashboard.view'];
        }
        if ($path === 'profile' || str_starts_with($path, 'profile/') || str_starts_with($path, 'notifications')) {
            return ['dashboard.view'];
        }

        // Sản phẩm / biến thể / ảnh.
        if ($path === 'products/bulk') {
            return [$request->input('action') === 'delete' ? 'products.delete' : 'products.update'];
        }
        if (preg_match('#^products/\d+/variants(/.*)?$#', $path)) {
            return $write ? ['products.manage_variants'] : ['products.view'];
        }
        if (preg_match('#^products/\d+/images(/.*)?$#', $path)) {
            return $write ? ['products.manage_images'] : ['products.view'];
        }
        if ($path === 'products' || $path === 'products/export' || preg_match('#^products/\d+(/.*)?$#', $path)) {
            if (! $write) {
                return ['products.view'];
            }
            return match (true) {
                $method === 'POST' && $path === 'products' => ['products.create'],
                $method === 'DELETE' => ['products.delete'],
                str_ends_with($path, '/restore') => ['products.restore'],
                default => ['products.update'],
            };
        }

        // Danh mục/thương hiệu/bộ sưu tập/màu/size.
        foreach (['categories', 'brands', 'collections', 'colors', 'sizes'] as $resource) {
            if ($path === $resource || str_starts_with($path, $resource.'/')) {
                if (preg_match('#^collections/\d+/products$#', $path)) {
                    return $write ? ['collections.manage'] : ['collections.manage', 'products.view'];
                }
                return $write ? [$resource.'.manage'] : [$resource.'.manage', 'products.view'];
            }
        }
        if ($path === 'catalog/images') {
            return ['categories.manage', 'brands.manage', 'collections.manage'];
        }

        // Tồn kho / kho.
        if (str_starts_with($path, 'inventory')) {
            return match (true) {
                $path === 'inventory/reconcile' => ['inventory.manage'],
                $path === 'inventory/adjustment' => ['inventory.adjust'],
                $path === 'inventory/transfer' => ['inventory.transfer'],
                $write && str_starts_with($path, 'inventory/warehouses') => ['inventory.manage'],
                $write && in_array($path, ['inventory/import', 'inventory/export', 'inventory/damage', 'inventory/return'], true) => ['inventory.manage'],
                $write && str_ends_with($path, '/reorder-point') => ['inventory.manage'],
                default => ['inventory.view'],
            };
        }

        // Đơn hàng / thanh toán / vận chuyển / mã giảm / đánh giá.
        if (preg_match('#^orders/\d+/transition$#', $path) || preg_match('#^orders/[^/]+/transition$#', $path)) {
            return [$request->input('action') === 'cancel' ? 'orders.cancel' : 'orders.update'];
        }
        if ($path === 'orders' || str_starts_with($path, 'orders/')) {
            return ['orders.view'];
        }
        if (preg_match('#^payments/\d+/mark-paid$#', $path)) {
            return ['orders.update'];
        }
        if (preg_match('#^payments/\d+/refund$#', $path)) {
            return ['payments.refund'];
        }
        if ($path === 'payments' || str_starts_with($path, 'payments/')) {
            return ['payments.view'];
        }
        if ($path === 'shipments' || str_starts_with($path, 'shipments/')) {
            return ['shipping.manage'];
        }
        if ($path === 'shipping-methods' || str_starts_with($path, 'shipping-methods/')) {
            return $write ? ['shipping.manage'] : ['shipping.manage', 'orders.view'];
        }
        if ($path === 'coupons' || str_starts_with($path, 'coupons/')) {
            return ['coupons.manage'];
        }
        if ($path === 'reviews' || str_starts_with($path, 'reviews/')) {
            return ['reviews.moderate'];
        }

        // Khách hàng / nhân viên / vai trò.
        if ($path === 'customers' || str_starts_with($path, 'customers/')) {
            return $write ? ['customers.update'] : ['customers.view'];
        }
        if ($path === 'staff' || str_starts_with($path, 'staff/')) {
            return ['users.manage'];
        }
        if ($path === 'roles' || str_starts_with($path, 'roles/') || $path === 'permissions') {
            return $write ? ['roles.manage'] : ['roles.manage', 'users.manage'];
        }

        // Hệ thống: audit / báo cáo / cài đặt / nội dung.
        if (str_starts_with($path, 'audit-logs')) {
            return ['audit.view'];
        }
        if (preg_match('#^reports/([^/]+)#', $path, $m)) {
            return ['reports.view'];
        }
        if ($path === 'settings') {
            return ['settings.manage'];
        }
        if (str_starts_with($path, 'content/')) {
            return ['content.manage'];
        }

        return null;
    }
}
