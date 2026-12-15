<?php

use App\Http\Controllers\Api\V1\Admin\AdminSessionController;
use App\Http\Controllers\Api\V1\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Api\V1\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Api\V1\Admin\CatalogImageController;
use App\Http\Controllers\Api\V1\Admin\CollectionController as AdminCollectionController;
use App\Http\Controllers\Api\V1\Admin\ColorController as AdminColorController;
use App\Http\Controllers\Api\V1\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\V1\Admin\InventoryController;
use App\Http\Controllers\Api\V1\Admin\InventoryTransactionController;
use App\Http\Controllers\Api\V1\Admin\CouponController as AdminCouponController;
use App\Http\Controllers\Api\V1\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Api\V1\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Api\V1\Admin\PaymentController as AdminPaymentController;
use App\Http\Controllers\Api\V1\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Api\V1\Admin\ProductImageController;
use App\Http\Controllers\Api\V1\Admin\ProductVariantController;
use App\Http\Controllers\Api\V1\Admin\AdminProfileController;
use App\Http\Controllers\Api\V1\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Api\V1\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Api\V1\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Api\V1\Admin\SettingController as AdminSettingController;
use App\Http\Controllers\Api\V1\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Api\V1\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Api\V1\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\Api\V1\Admin\ShipmentController as AdminShipmentController;
use App\Http\Controllers\Api\V1\Admin\ShippingMethodController as AdminShippingMethodController;
use App\Http\Controllers\Api\V1\Admin\SizeController as AdminSizeController;
use App\Http\Controllers\Api\V1\Admin\WarehouseController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CartController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CheckoutController;
use App\Http\Controllers\Api\V1\Customer\CustomerAddressController;
use App\Http\Controllers\Api\V1\Customer\CustomerController;
use App\Http\Controllers\Api\V1\Customer\CustomerOrderController;
use App\Http\Controllers\Api\V1\Customer\CustomerReviewController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\WishlistController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API v1 — Product + Inventory + Cart + Auth/Customer + Order/Checkout + Wishlist + Review (Sanctum)
|--------------------------------------------------------------------------
| Public: chỉ dữ liệu published/active. Admin: auth:sanctum + tài khoản
| active + Policy/RBAC theo từng action. Rate limit: api 120/phút,
| login/register/forgot/reset 5/phút (AppServiceProvider).
*/

Route::prefix('v1')->group(function () {
    // ---- Auth + Customer ----
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:register');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('auth/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:forgot-password');
    Route::post('auth/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:reset-password');
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::post('auth/change-password', [AuthController::class, 'changePassword']);
        Route::post('auth/revoke-all', [AuthController::class, 'revokeAll']);
        Route::delete('auth/tokens/{token}', [AuthController::class, 'revokeToken'])->whereNumber('token');

        Route::prefix('customer')->group(function () {
            Route::get('overview', [CustomerController::class, 'overview']);
            Route::get('profile', [CustomerController::class, 'profile']);
            Route::put('profile', [CustomerController::class, 'updateProfile']);
            Route::patch('profile', [CustomerController::class, 'updateProfile']);

            Route::get('addresses', [CustomerAddressController::class, 'index']);
            Route::post('addresses', [CustomerAddressController::class, 'store']);
            Route::get('addresses/{address}', [CustomerAddressController::class, 'show'])->whereNumber('address');
            Route::put('addresses/{address}', [CustomerAddressController::class, 'update'])->whereNumber('address');
            Route::patch('addresses/{address}', [CustomerAddressController::class, 'update'])->whereNumber('address');
            Route::delete('addresses/{address}', [CustomerAddressController::class, 'destroy'])->whereNumber('address');
            Route::post('addresses/{address}/default', [CustomerAddressController::class, 'setDefault'])->whereNumber('address');

            Route::get('orders', [CustomerOrderController::class, 'index']);
            Route::get('orders/{order}', [CustomerOrderController::class, 'show']);
            Route::post('orders/{order}/cancel', [CustomerOrderController::class, 'cancel']);

            // ---- Đánh giá của khách (chỉ đơn đã giao, chờ kiểm duyệt) ----
            Route::get('reviewable-items', [CustomerReviewController::class, 'reviewable']);
            Route::get('reviews', [CustomerReviewController::class, 'index']);
            Route::post('reviews', [CustomerReviewController::class, 'store'])->middleware('throttle:review');
            Route::patch('reviews/{review}', [CustomerReviewController::class, 'update'])->whereNumber('review')->middleware('throttle:review');
            Route::put('reviews/{review}', [CustomerReviewController::class, 'update'])->whereNumber('review')->middleware('throttle:review');
            Route::post('reviews/{review}', [CustomerReviewController::class, 'update'])->whereNumber('review')->middleware('throttle:review');
            Route::delete('reviews/{review}', [CustomerReviewController::class, 'destroy'])->whereNumber('review');
        });

        // Đánh dấu hữu ích: cần đăng nhập, chống trùng theo user.
        Route::post('reviews/{review}/helpful', [ReviewController::class, 'markHelpful'])->whereNumber('review')->middleware('throttle:review-helpful');
        Route::delete('reviews/{review}/helpful', [ReviewController::class, 'unmarkHelpful'])->whereNumber('review')->middleware('throttle:review-helpful');
    });

    // ---- Public catalog ----
    Route::get('products', [ProductController::class, 'index']);
    Route::get('products/{slug}', [ProductController::class, 'show']);
    Route::get('products/{slug}/reviews', [ReviewController::class, 'index']);

    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('categories/{slug}', [CatalogController::class, 'category']);
    Route::get('categories/{slug}/products', [CatalogController::class, 'categoryProducts']);

    Route::get('brands', [CatalogController::class, 'brands']);
    Route::get('brands/{slug}', [CatalogController::class, 'brand']);
    Route::get('brands/{slug}/products', [CatalogController::class, 'brandProducts']);

    Route::get('collections', [CatalogController::class, 'collections']);
    Route::get('collections/{slug}', [CatalogController::class, 'collection']);
    Route::get('collections/{slug}/products', [CatalogController::class, 'collectionProducts']);

    Route::get('colors', [CatalogController::class, 'colors']);
    Route::get('sizes', [CatalogController::class, 'sizes']);

    // ---- Cart: guest bằng X-Guest-Token (server cấp) hoặc customer Bearer Sanctum ----
    Route::prefix('cart')->middleware('throttle:120,1')->group(function () {
        Route::get('/', [CartController::class, 'show']);
        Route::post('items', [CartController::class, 'addItem']);
        Route::patch('items/{item}', [CartController::class, 'updateItem'])->whereNumber('item');
        Route::put('items/{item}', [CartController::class, 'updateItem'])->whereNumber('item');
        Route::delete('items/{item}', [CartController::class, 'removeItem'])->whereNumber('item');
        Route::delete('/', [CartController::class, 'clear']);
        Route::post('coupon', [CartController::class, 'applyCoupon']);
        Route::delete('coupon', [CartController::class, 'removeCoupon']);
        Route::post('merge', [CartController::class, 'merge'])->middleware(['auth:sanctum', 'active.user']);
    });

    // ---- Wishlist: guest bằng X-Guest-Token (dùng chung Cart) hoặc customer Bearer ----
    Route::prefix('wishlist')->middleware('throttle:120,1')->group(function () {
        Route::get('/', [WishlistController::class, 'show']);
        Route::post('items', [WishlistController::class, 'addItem']);
        Route::delete('items/{product}', [WishlistController::class, 'removeItem'])->whereNumber('product');
        Route::delete('/', [WishlistController::class, 'clear']);
        Route::post('check', [WishlistController::class, 'check']);
        Route::post('merge', [WishlistController::class, 'merge'])->middleware(['auth:sanctum', 'active.user']);
    });

    // ---- Checkout / Order (guest token hoặc Sanctum, không bắt buộc tài khoản) ----
    Route::get('checkout/methods', [CheckoutController::class, 'methods']);
    Route::post('checkout', [CheckoutController::class, 'placeOrder'])->middleware('throttle:checkout');
    Route::post('orders/lookup', [CheckoutController::class, 'lookup'])->middleware('throttle:order-lookup');
    Route::post('orders/{orderNumber}/cancel', [CheckoutController::class, 'cancelGuest'])->middleware('throttle:order-lookup');

    // ---- Admin Foundation (Giai đoạn 1): phiên đăng nhập quản trị ----
    Route::post('admin/auth/login', [AdminSessionController::class, 'login'])->middleware('throttle:login');
    Route::middleware(['auth:sanctum', 'active.user'])->group(function () {
        Route::get('admin/me', [AdminSessionController::class, 'me'])->middleware('admin.access');
        Route::post('admin/auth/logout', [AdminSessionController::class, 'logout']);
    });

    // ---- Admin Dashboard (Giai đoạn 2): thống kê dữ liệu thật, dashboard.view ----
    Route::prefix('admin/dashboard')->middleware(['auth:sanctum', 'active.user', 'admin.access', 'admin.permission'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index']);
        Route::get('overview', [AdminDashboardController::class, 'overview']);
        Route::get('revenue', [AdminDashboardController::class, 'revenue']);
        Route::get('orders', [AdminDashboardController::class, 'orders']);
        Route::get('customers', [AdminDashboardController::class, 'customers']);
        Route::get('top-products', [AdminDashboardController::class, 'topProducts']);
        Route::get('low-stock', [AdminDashboardController::class, 'lowStock']);
        Route::get('recent-orders', [AdminDashboardController::class, 'recentOrders']);
    });

    // ---- Admin ----
    Route::prefix('admin')->middleware(['auth:sanctum', 'active.user', 'admin.permission'])->group(function () {
        Route::get('products', [AdminProductController::class, 'index']);
        Route::post('products', [AdminProductController::class, 'store']);
        Route::post('products/bulk', [AdminProductController::class, 'bulk']);
        Route::get('products/export', [AdminProductController::class, 'export']);
        Route::get('products/{product}', [AdminProductController::class, 'show'])->whereNumber('product');
        Route::put('products/{product}', [AdminProductController::class, 'update'])->whereNumber('product');
        Route::patch('products/{product}', [AdminProductController::class, 'update'])->whereNumber('product');
        Route::patch('products/{product}/status', [AdminProductController::class, 'updateStatus'])->whereNumber('product');
        Route::delete('products/{product}', [AdminProductController::class, 'destroy'])->whereNumber('product');
        Route::post('products/{product}/restore', [AdminProductController::class, 'restore'])->whereNumber('product');

        Route::get('products/{product}/variants', [ProductVariantController::class, 'index'])->whereNumber(['product']);
        Route::post('products/{product}/variants', [ProductVariantController::class, 'store'])->whereNumber('product');
        Route::get('products/{product}/variants/check', [ProductVariantController::class, 'check'])->whereNumber('product');
        Route::get('products/{product}/variants/{variant}', [ProductVariantController::class, 'show'])->whereNumber(['product', 'variant']);
        Route::put('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])->whereNumber(['product', 'variant']);
        Route::patch('products/{product}/variants/{variant}', [ProductVariantController::class, 'update'])->whereNumber(['product', 'variant']);
        Route::patch('products/{product}/variants/{variant}/status', [ProductVariantController::class, 'updateStatus'])->whereNumber(['product', 'variant']);
        Route::delete('products/{product}/variants/{variant}', [ProductVariantController::class, 'destroy'])->whereNumber(['product', 'variant']);
        Route::post('products/{product}/variants/{variant}/restore', [ProductVariantController::class, 'restore'])->whereNumber(['product', 'variant']);

        Route::get('products/{product}/images', [ProductImageController::class, 'index'])->whereNumber('product');
        Route::post('products/{product}/images', [ProductImageController::class, 'store'])->whereNumber('product');
        Route::put('products/{product}/images/reorder', [ProductImageController::class, 'reorder'])->whereNumber('product');
        Route::patch('products/{product}/images/reorder', [ProductImageController::class, 'reorder'])->whereNumber('product');
        Route::patch('products/{product}/images/{image}', [ProductImageController::class, 'update'])->whereNumber(['product', 'image']);
        Route::put('products/{product}/images/{image}', [ProductImageController::class, 'update'])->whereNumber(['product', 'image']);
        Route::post('products/{product}/images/{image}/primary', [ProductImageController::class, 'setPrimary'])->whereNumber(['product', 'image']);
        Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->whereNumber(['product', 'image']);

        foreach ([
            'categories' => [AdminCategoryController::class, 'category'],
            'brands' => [AdminBrandController::class, 'brand'],
            'collections' => [AdminCollectionController::class, 'collection'],
        ] as $uri => [$controller, $param]) {
            Route::get($uri, [$controller, 'index']);
            Route::post($uri, [$controller, 'store']);
            Route::get("$uri/{{$param}}", [$controller, 'show'])->whereNumber($param);
            Route::put("$uri/{{$param}}", [$controller, 'update'])->whereNumber($param);
            Route::patch("$uri/{{$param}}", [$controller, 'update'])->whereNumber($param);
            Route::delete("$uri/{{$param}}", [$controller, 'destroy'])->whereNumber($param);
            Route::post("$uri/{{$param}}/restore", [$controller, 'restore'])->whereNumber($param);
        }

        // ---- Admin Catalog (Giai đoạn 4): màu/size + ảnh catalog ----
        foreach ([
            'colors' => [AdminColorController::class, 'color'],
            'sizes' => [AdminSizeController::class, 'size'],
        ] as $uri => [$controller, $param]) {
            Route::get($uri, [$controller, 'index']);
            Route::post($uri, [$controller, 'store']);
            Route::get("$uri/{{$param}}", [$controller, 'show'])->whereNumber($param);
            Route::put("$uri/{{$param}}", [$controller, 'update'])->whereNumber($param);
            Route::patch("$uri/{{$param}}", [$controller, 'update'])->whereNumber($param);
            Route::delete("$uri/{{$param}}", [$controller, 'destroy'])->whereNumber($param);
        }
        Route::post('catalog/images', [CatalogImageController::class, 'store']);

        Route::get('collections/{collection}/products', [AdminCollectionController::class, 'products'])->whereNumber('collection');
        Route::post('collections/{collection}/products', [AdminCollectionController::class, 'attachProducts'])->whereNumber('collection');
        Route::delete('collections/{collection}/products', [AdminCollectionController::class, 'detachProducts'])->whereNumber('collection');

        // ---- Admin Inventory (tồn kho / kho / sổ cái) ----
        Route::get('inventory', [InventoryController::class, 'index']);
        Route::get('inventory/dashboard', [InventoryController::class, 'dashboard']);
        Route::get('inventory/alerts', [InventoryController::class, 'alerts']);
        Route::get('inventory/reconcile', [InventoryController::class, 'reconcile']);
        Route::get('inventory/transactions', [InventoryTransactionController::class, 'index']);
        Route::get('inventory/transactions/{transaction}', [InventoryTransactionController::class, 'show'])->whereNumber('transaction');
        Route::get('inventory/products/{product}', [InventoryController::class, 'byProduct'])->whereNumber('product');
        Route::get('inventory/variants/{variant}', [InventoryController::class, 'byVariant'])->whereNumber('variant');
        Route::get('inventory/variants/{variant}/warehouses/{warehouse}', [InventoryController::class, 'showByVariantWarehouse'])->whereNumber(['variant', 'warehouse']);
        Route::put('inventory/variants/{variant}/warehouses/{warehouse}/reorder-point', [InventoryController::class, 'updateReorderPointByVariantWarehouse'])->whereNumber(['variant', 'warehouse']);
        Route::patch('inventory/variants/{variant}/warehouses/{warehouse}/reorder-point', [InventoryController::class, 'updateReorderPointByVariantWarehouse'])->whereNumber(['variant', 'warehouse']);
        Route::post('inventory/import', [InventoryController::class, 'import'])->name('admin.inventory.import');
        Route::post('inventory/export', [InventoryController::class, 'export'])->name('admin.inventory.export');
        Route::post('inventory/damage', [InventoryController::class, 'damage'])->name('admin.inventory.damage');
        Route::post('inventory/return', [InventoryController::class, 'returnStock'])->name('admin.inventory.return');
        Route::post('inventory/adjustment', [InventoryController::class, 'adjustment'])->name('admin.inventory.adjustment');
        Route::post('inventory/transfer', [InventoryController::class, 'transfer'])->name('admin.inventory.transfer');

        Route::get('inventory/warehouses', [WarehouseController::class, 'index']);
        Route::post('inventory/warehouses', [WarehouseController::class, 'store']);
        Route::get('inventory/warehouses/{warehouse}', [WarehouseController::class, 'show'])->whereNumber('warehouse');
        Route::put('inventory/warehouses/{warehouse}', [WarehouseController::class, 'update'])->whereNumber('warehouse');
        Route::patch('inventory/warehouses/{warehouse}', [WarehouseController::class, 'update'])->whereNumber('warehouse');
        Route::delete('inventory/warehouses/{warehouse}', [WarehouseController::class, 'destroy'])->whereNumber('warehouse');
        Route::post('inventory/warehouses/{warehouse}/restore', [WarehouseController::class, 'restore'])->whereNumber('warehouse');

        // ---- Admin Orders (RBAC orders.view/update/cancel) ----
        Route::get('orders', [AdminOrderController::class, 'index']);
        Route::get('orders/{order}', [AdminOrderController::class, 'show']);
        Route::post('orders/{order}/transition', [AdminOrderController::class, 'transition']);

        // ---- Admin Payments (Giai đoạn 6: payments.view/refund, mark-paid theo orders.update) ----
        Route::get('payments', [AdminPaymentController::class, 'index']);
        Route::get('payments/methods', [AdminPaymentController::class, 'methods']);
        Route::get('payments/{payment}', [AdminPaymentController::class, 'show'])->whereNumber('payment');
        Route::post('payments/{payment}/mark-paid', [AdminPaymentController::class, 'markPaid'])->whereNumber('payment');
        Route::post('payments/{payment}/refund', [AdminPaymentController::class, 'refund'])->whereNumber('payment');

        // ---- Admin Shipping (Giai đoạn 6: shipping.manage, cập nhật thủ công) ----
        Route::get('shipments', [AdminShipmentController::class, 'index']);
        Route::get('shipments/{shipment}', [AdminShipmentController::class, 'show'])->whereNumber('shipment');
        Route::put('shipments/{shipment}', [AdminShipmentController::class, 'update'])->whereNumber('shipment');
        Route::patch('shipments/{shipment}', [AdminShipmentController::class, 'update'])->whereNumber('shipment');

        Route::get('shipping-methods', [AdminShippingMethodController::class, 'index']);
        Route::post('shipping-methods', [AdminShippingMethodController::class, 'store']);
        Route::get('shipping-methods/{shippingMethod}', [AdminShippingMethodController::class, 'show'])->whereNumber('shippingMethod');
        Route::put('shipping-methods/{shippingMethod}', [AdminShippingMethodController::class, 'update'])->whereNumber('shippingMethod');
        Route::patch('shipping-methods/{shippingMethod}', [AdminShippingMethodController::class, 'update'])->whereNumber('shippingMethod');
        Route::delete('shipping-methods/{shippingMethod}', [AdminShippingMethodController::class, 'destroy'])->whereNumber('shippingMethod');

        // ---- Admin Coupons (Giai đoạn 6: coupons.manage) ----
        Route::get('coupons', [AdminCouponController::class, 'index']);
        Route::post('coupons', [AdminCouponController::class, 'store']);
        Route::get('coupons/{coupon}', [AdminCouponController::class, 'show'])->whereNumber('coupon');
        Route::put('coupons/{coupon}', [AdminCouponController::class, 'update'])->whereNumber('coupon');
        Route::patch('coupons/{coupon}', [AdminCouponController::class, 'update'])->whereNumber('coupon');
        Route::delete('coupons/{coupon}', [AdminCouponController::class, 'destroy'])->whereNumber('coupon');
        Route::post('coupons/{coupon}/restore', [AdminCouponController::class, 'restore'])->whereNumber('coupon');

        // ---- Admin Customers (Giai đoạn 7: customers.view/update, chỉ role Customer) ----
        Route::get('customers', [AdminCustomerController::class, 'index']);
        Route::get('customers/stats', [AdminCustomerController::class, 'stats']);
        Route::get('customers/export', [AdminCustomerController::class, 'export']);
        Route::get('customers/{customer}', [AdminCustomerController::class, 'show'])->whereNumber('customer');
        Route::put('customers/{customer}', [AdminCustomerController::class, 'update'])->whereNumber('customer');
        Route::patch('customers/{customer}', [AdminCustomerController::class, 'update'])->whereNumber('customer');
        Route::post('customers/{customer}/lock', [AdminCustomerController::class, 'lock'])->whereNumber('customer');
        Route::post('customers/{customer}/unlock', [AdminCustomerController::class, 'unlock'])->whereNumber('customer');
        Route::delete('customers/{customer}', [AdminCustomerController::class, 'destroy'])->whereNumber('customer');
        Route::post('customers/{customer}/restore', [AdminCustomerController::class, 'restore'])->whereNumber('customer');
        Route::post('customers/{customer}/password-reset', [AdminCustomerController::class, 'sendPasswordReset'])->whereNumber('customer');
        Route::post('customers/{customer}/notes', [AdminCustomerController::class, 'storeNote'])->whereNumber('customer');

        // ---- Admin Staff & RBAC (Giai đoạn 8: users.manage / roles.manage) ----
        Route::get('staff', [AdminStaffController::class, 'index']);
        Route::post('staff', [AdminStaffController::class, 'store']);
        Route::get('staff/{staff}', [AdminStaffController::class, 'show'])->whereNumber('staff');
        Route::put('staff/{staff}', [AdminStaffController::class, 'update'])->whereNumber('staff');
        Route::patch('staff/{staff}', [AdminStaffController::class, 'update'])->whereNumber('staff');
        Route::post('staff/{staff}/lock', [AdminStaffController::class, 'lock'])->whereNumber('staff');
        Route::post('staff/{staff}/unlock', [AdminStaffController::class, 'unlock'])->whereNumber('staff');
        Route::delete('staff/{staff}', [AdminStaffController::class, 'destroy'])->whereNumber('staff');
        Route::post('staff/{staff}/restore', [AdminStaffController::class, 'restore'])->whereNumber('staff');
        Route::post('staff/{staff}/password-reset', [AdminStaffController::class, 'sendPasswordReset'])->whereNumber('staff');
        Route::get('roles', [AdminRoleController::class, 'index']);
        Route::post('roles', [AdminRoleController::class, 'store']);
        Route::put('roles/{role}', [AdminRoleController::class, 'update'])->whereNumber('role');
        Route::patch('roles/{role}', [AdminRoleController::class, 'update'])->whereNumber('role');
        Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->whereNumber('role');
        Route::put('roles/{role}/permissions', [AdminRoleController::class, 'syncPermissions'])->whereNumber('role');
        Route::get('permissions', [AdminRoleController::class, 'permissions']);
        Route::put('profile', [AdminProfileController::class, 'update']);
        Route::patch('profile', [AdminProfileController::class, 'update']);
        Route::post('profile/avatar', [AdminProfileController::class, 'updateAvatar']);

        // ---- Admin System (Giai đoạn 9: thông báo/audit/báo cáo/cài đặt/nội dung) ----
        Route::get('notifications', [AdminNotificationController::class, 'index']);
        Route::post('notifications/read', [AdminNotificationController::class, 'markRead']);
        Route::get('audit-logs', [AdminAuditLogController::class, 'index']);
        Route::get('audit-logs/export', [AdminAuditLogController::class, 'export']);
        Route::get('audit-logs/{auditLog}', [AdminAuditLogController::class, 'show'])->whereNumber('auditLog');
        Route::get('reports/{type}', [AdminReportController::class, 'show']);
        Route::get('reports/{type}/export', [AdminReportController::class, 'export']);
        Route::get('settings', [AdminSettingController::class, 'index']);
        Route::put('settings', [AdminSettingController::class, 'update']);
        Route::patch('settings', [AdminSettingController::class, 'update']);
        Route::get('content/banners', [AdminSettingController::class, 'banners']);
        Route::post('content/banners', [AdminSettingController::class, 'storeBanner']);
        Route::put('content/banners/{banner}', [AdminSettingController::class, 'updateBanner'])->whereNumber('banner');
        Route::patch('content/banners/{banner}', [AdminSettingController::class, 'updateBanner'])->whereNumber('banner');
        Route::delete('content/banners/{banner}', [AdminSettingController::class, 'destroyBanner'])->whereNumber('banner');
        Route::get('content/pages', [AdminSettingController::class, 'pages']);
        Route::post('content/pages', [AdminSettingController::class, 'storePage']);
        Route::put('content/pages/{page}', [AdminSettingController::class, 'updatePage'])->whereNumber('page');
        Route::patch('content/pages/{page}', [AdminSettingController::class, 'updatePage'])->whereNumber('page');
        Route::delete('content/pages/{page}', [AdminSettingController::class, 'destroyPage'])->whereNumber('page');
        Route::get('content/newsletters', [AdminSettingController::class, 'newsletters']);
        Route::get('content/newsletters/export', [AdminSettingController::class, 'exportNewsletters']);
        Route::put('content/newsletters/{newsletter}', [AdminSettingController::class, 'updateNewsletter'])->whereNumber('newsletter');
        Route::patch('content/newsletters/{newsletter}', [AdminSettingController::class, 'updateNewsletter'])->whereNumber('newsletter');

        // ---- Admin Reviews (RBAC reviews.moderate) ----
        Route::get('reviews', [AdminReviewController::class, 'index']);
        Route::get('reviews/{review}', [AdminReviewController::class, 'show'])->whereNumber('review');
        Route::post('reviews/{review}/moderate', [AdminReviewController::class, 'moderate'])->whereNumber('review');

        Route::get('inventory/{inventory}', [InventoryController::class, 'show'])->whereNumber('inventory');
        Route::put('inventory/{inventory}/reorder-point', [InventoryController::class, 'updateReorderPoint'])->whereNumber('inventory');
        Route::patch('inventory/{inventory}/reorder-point', [InventoryController::class, 'updateReorderPoint'])->whereNumber('inventory');
    });
});
