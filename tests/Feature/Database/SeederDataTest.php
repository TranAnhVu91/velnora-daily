<?php

namespace Tests\Feature\Database;

use App\Models\ActivityLog;
use App\Models\Banner;
use App\Models\Brand;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\CustomerAddress;
use App\Models\CustomerProfile;
use App\Models\Inventory;
use App\Models\InventoryTransaction;
use App\Models\Newsletter;
use App\Models\Order;
use App\Models\OrderAddress;
use App\Models\OrderItem;
use App\Models\OrderNote;
use App\Models\OrderStatusHistory;
use App\Models\Page;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\PaymentTransaction;
use App\Models\Permission;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPromotion;
use App\Models\ProductReview;
use App\Models\ProductReviewImage;
use App\Models\ProductVariant;
use App\Models\Refund;
use App\Models\Role;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\ShipmentHistory;
use App\Models\ShippingMethod;
use App\Models\Size;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\Wishlist;
use App\Models\WishlistItem;
use Database\Seeders\CouponSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Kiểm chứng dữ liệu mẫu sau DatabaseSeeder trên MySQL test riêng
 * (fashion_store_test): số lượng chính xác, tính nhất quán tồn kho/
 * đơn hàng/thanh toán/vận chuyển, idempotent, guard production,
 * factories. Xem docs/database/08-seeders-testing.md.
 */
class SeederDataTest extends DatabaseTestCase
{
    private function seedAll(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    public function test_exact_counts_and_identity_data(): void
    {
        $this->seedAll();

        // 1 Super Admin + 20 khách, không còn nhân sự mẫu thừa.
        $this->assertSame(21, User::count());
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $this->assertTrue($admin->hasRole('Super Admin'));
        $this->assertSame(1, User::whereHas('roles', fn ($q) => $q->where('name', 'Super Admin'))->count());
        $this->assertSame(20, User::whereHas('roles', fn ($q) => $q->where('name', 'Customer'))->count());
        $this->assertTrue(Hash::isHashed($admin->password));

        $this->assertSame(7, Role::count());
        $this->assertSame(34, Permission::count()); // 27 module Product + inventory.adjust/transfer + dashboard.view/view_revenue + colors/sizes.manage + audit.view
        $this->assertSame(20, CustomerProfile::count());
        $this->assertSame(28, CustomerAddress::count());

        $customers = User::whereHas('roles', fn ($q) => $q->where('name', 'Customer'))->with(['profile', 'addresses'])->get();
        $this->assertCount(20, $customers);
        $this->assertSame(20, $customers->pluck('email')->unique()->count());
        $this->assertSame(20, $customers->pluck('phone')->unique()->count());
        $withMultipleAddresses = 0;
        foreach ($customers as $customer) {
            $this->assertNotNull($customer->profile, "Khách {$customer->email} thiếu profile");
            $this->assertGreaterThanOrEqual(1, $customer->addresses->count());
            $this->assertSame(1, $customer->addresses->where('is_default', true)->count(), "Khách {$customer->email} phải có đúng 1 địa chỉ mặc định");
            $this->assertMatchesRegularExpression('/^0\d{9}$/', $customer->phone);
            $this->assertNotSame($customer->name, Str::ascii($customer->name), 'Tên khách phải là tiếng Việt có dấu');
            if ($customer->addresses->count() > 1) {
                $withMultipleAddresses++;
            }
        }
        $this->assertGreaterThan(0, $withMultipleAddresses);

        $this->assertSame(
            ['Áo nữ', 'Áo sơ mi', 'Áo kiểu', 'Đầm', 'Váy', 'Chân váy', 'Quần nữ', 'Quần jeans', 'Áo khoác', 'Phụ kiện'],
            Category::orderBy('sort_order')->pluck('name')->all()
        );
        $this->assertSame(3, Brand::count());
        $this->assertContains('VELNORA DAILY', Brand::pluck('name')->all());

        $colors = Color::orderBy('sort_order')->get();
        $this->assertSame(['Ivory', 'Beige', 'Taupe', 'Black', 'White', 'Brown', 'Grey', 'Navy', 'Cream', 'Olive'], $colors->pluck('name')->all());
        $this->assertSame('#F7F4EF', $colors[0]->hex_code);
        $this->assertSame('#E5DDD2', $colors[1]->hex_code);
        $this->assertSame('#B6A697', $colors[2]->hex_code);
        $this->assertSame('#171717', $colors[3]->hex_code);
        foreach ($colors as $color) {
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $color->hex_code);
        }

        $this->assertSame(['XS', 'S', 'M', 'L', 'XL'], Size::orderBy('sort_order')->pluck('code')->all());
        $this->assertSame(
            ['Everyday Essentials', 'Minimalist Office', 'Casual Elegance', 'Timeless Collection'],
            Collection::orderBy('sort_order')->pluck('name')->all()
        );
        foreach (Collection::withCount('products')->get() as $collection) {
            $this->assertGreaterThanOrEqual(5, $collection->products_count, "Collection {$collection->name} phải có nhiều sản phẩm");
        }

        $this->assertSame(30, Product::count());
        $this->assertSame(10, Order::count());
        $this->assertSame(4, PaymentMethod::count());
        $this->assertSame(3, ShippingMethod::count());
        $this->assertSame(['FASHION15', 'FREESHIP', 'NEWUSER50', 'SUMMER20', 'WELCOME10'], Coupon::orderBy('code')->pluck('code')->all());
        $this->assertSame(4, Banner::count());
        $this->assertSame(['New Arrivals', 'Timeless Collection', 'Summer Essentials', 'Best Sellers'], Banner::orderBy('sort_order')->pluck('title')->all());
        $this->assertSame(5, Page::count());
        $this->assertSame(10, Newsletter::count());
        $this->assertSame(10, Newsletter::pluck('email')->unique()->count());
    }

    public function test_catalog_products_images_variants_and_prices(): void
    {
        $this->seedAll();

        $products = Product::with(['brand', 'categories', 'collections', 'images', 'variants.color', 'variants.size'])->get();
        $this->assertCount(30, $products);
        $this->assertSame(30, $products->pluck('slug')->unique()->count());
        $this->assertSame(30, $products->pluck('sku')->unique()->count());
        $this->assertGreaterThan(0, $products->where('status', 'draft')->count(), 'Phải có sản phẩm chưa xuất bản');
        $this->assertGreaterThan(0, $products->where('is_featured', true)->count(), 'Phải có sản phẩm nổi bật/bán chạy');
        $this->assertGreaterThan(0, $products->whereNotNull('compare_at_price')->count(), 'Phải có sản phẩm giảm giá');

        $allSkus = [];
        foreach ($products as $product) {
            $this->assertNotNull($product->brand);
            $this->assertMatchesRegularExpression('/^[a-z0-9-]+$/', $product->slug);
            $this->assertNotSame($product->name, Str::ascii($product->name), "Tên sản phẩm phải là tiếng Việt: {$product->name}");
            $this->assertNotEmpty($product->short_description);
            $this->assertNotEmpty($product->description);
            $this->assertNotEmpty($product->material);
            $this->assertNotEmpty($product->care_instructions);
            $this->assertSame(1, $product->categories->where('pivot.is_primary', true)->count(), "Sản phẩm {$product->sku} phải có đúng 1 danh mục chính");
            $this->assertEqualsWithDelta(floor((float) $product->price), (float) $product->price, 0.001, 'Giá phải là VND nguyên');
            $this->assertGreaterThan(0, (float) $product->price);
            if ($product->compare_at_price !== null) {
                $this->assertGreaterThan((float) $product->price, (float) $product->compare_at_price);
            }
            if ($product->status === 'draft') {
                $this->assertNull($product->published_at);
            }

            $this->assertGreaterThanOrEqual(3, $product->images->count());
            $this->assertLessThanOrEqual(5, $product->images->count());
            $this->assertSame(1, $product->images->where('is_primary', true)->count(), "Sản phẩm {$product->sku} phải có đúng 1 ảnh chính");
            foreach ($product->images as $image) {
                $this->assertNotEmpty($image->alt_text);
                $this->assertFileExists(public_path(ltrim($image->image_path, '/')), "Ảnh không tồn tại trên đĩa: {$image->image_path}");
            }

            $this->assertGreaterThanOrEqual(4, $product->variants->count());
            $this->assertLessThanOrEqual(12, $product->variants->count());
            $combos = [];
            foreach ($product->variants as $variant) {
                $this->assertMatchesRegularExpression(
                    '/^[A-Z]{3}-P\d{2}-(IVO|BEI|TAU|BLK|WHT|BRN|GRY|NVY|CRM|OLV)-(XS|S|M|L|XL)$/',
                    $variant->sku
                );
                $this->assertStringStartsWith($product->sku.'-', $variant->sku);
                $combo = $variant->color_id.'-'.$variant->size_id;
                $this->assertNotContains($combo, $combos, "Trùng tổ hợp màu/size ở {$product->sku}");
                $combos[] = $combo;
                $allSkus[] = $variant->sku;
                if ($variant->compare_at_price !== null) {
                    $this->assertGreaterThan((float) $variant->price, (float) $variant->compare_at_price);
                }
            }
        }
        $this->assertSame(count($allSkus), count(array_unique($allSkus)), 'SKU biến thể phải duy nhất');

        // Ảnh danh mục/bộ sưu tập/thương hiệu/banner cũng là asset thật.
        foreach (Category::pluck('image_path')->merge(Collection::pluck('image_path'))->merge(Brand::pluck('logo_path'))->merge(Banner::pluck('image_path')) as $path) {
            $this->assertFileExists(public_path(ltrim($path, '/')), "Asset không tồn tại: {$path}");
        }
    }

    public function test_inventory_and_ledger_are_consistent(): void
    {
        $this->seedAll();

        $warehouseCount = Warehouse::count();
        $this->assertSame(ProductVariant::count() * $warehouseCount, Inventory::count(), 'Mỗi biến thể × kho phải có dòng tồn');

        foreach (Inventory::all() as $inventory) {
            $this->assertSame(
                $inventory->quantity_on_hand - $inventory->quantity_reserved,
                $inventory->quantity_available
            );
            $this->assertGreaterThanOrEqual(0, $inventory->quantity_available);
            $this->assertGreaterThanOrEqual(0, $inventory->quantity_reserved);
        }
        $this->assertGreaterThan(0, Inventory::where('quantity_available', '>=', 20)->count(), 'Phải có tồn cao');
        $this->assertGreaterThan(0, Inventory::whereBetween('quantity_available', [1, 2])->count(), 'Phải có tồn thấp');
        $this->assertGreaterThan(0, Inventory::where('quantity_on_hand', 0)->count(), 'Phải có biến thể hết hàng');
        $this->assertGreaterThan(0, Inventory::where('quantity_reserved', '>', 0)->count(), 'Phải có tồn giữ chỗ');

        // Sản phẩm hết hàng: mọi biến thể tồn 0 nhưng status vẫn active.
        $outProduct = Product::where('sku', 'AAN-P28')->firstOrFail();
        $this->assertSame('active', $outProduct->status);
        $this->assertSame(0, Inventory::whereIn('product_variant_id', $outProduct->variants->pluck('id'))->sum('quantity_on_hand'));

        // Sổ cái: chạy lại từng biến thể, before/after/change khớp và
        // số dư cuối bằng quantity_available hiện tại.
        $types = InventoryTransaction::pluck('transaction_type')->unique()->all();
        foreach (['IMPORT', 'ORDER_RESERVED', 'ORDER_FULFILLED', 'RETURN', 'ADJUSTMENT'] as $type) {
            $this->assertContains($type, $types, "Thiếu loại giao dịch tồn kho {$type}");
        }
        $transactions = InventoryTransaction::orderBy('id')->get()->groupBy(fn ($tx) => $tx->product_variant_id.'-'.$tx->warehouse_id);
        foreach (Inventory::all() as $inventory) {
            $running = 0;
            foreach ($transactions[$inventory->product_variant_id.'-'.$inventory->warehouse_id] ?? [] as $tx) {
                $this->assertSame($running, $tx->quantity_before, "Sổ cái lệch before ở tx #{$tx->id}");
                $this->assertSame($tx->quantity_before + $tx->quantity_change, $tx->quantity_after, "Sổ cái lệch after ở tx #{$tx->id}");
                $running = $tx->quantity_after;
            }
            $this->assertSame($inventory->quantity_available, $running, "Số dư sổ cái không khớp tồn khả dụng của biến thể {$inventory->product_variant_id}");
        }
    }

    public function test_orders_payments_and_shipments_are_consistent(): void
    {
        $this->seedAll();

        $orders = Order::with(['items', 'addresses', 'statusHistories', 'payments.transactions', 'shipments.histories', 'couponUsage'])
            ->orderBy('order_number')->get();
        $this->assertSame(
            collect(range(1, 10))->map(fn ($n) => sprintf('ORD-202612-%04d', $n))->all(),
            $orders->pluck('order_number')->all()
        );
        $distribution = $orders->countBy('order_status')->all();
        $this->assertSame(2, $distribution['pending']);
        $this->assertSame(2, $distribution['confirmed']);
        $this->assertSame(2, $distribution['processing']);
        $this->assertSame(1, $distribution['shipping']);
        $this->assertSame(2, $distribution['delivered']);
        $this->assertSame(1, $distribution['cancelled']);

        foreach ($orders as $order) {
            $this->assertGreaterThanOrEqual(1, $order->items->count());
            $this->assertLessThanOrEqual(5, $order->items->count());
            $this->assertNotNull($order->addresses->firstWhere('type', 'shipping'), "Đơn {$order->order_number} thiếu địa chỉ snapshot");
            $this->assertSame('VND', $order->currency);

            $lineSum = $order->items->reduce(fn ($carry, $item) => bcadd($carry, (string) $item->line_total, 2), '0.00');
            $this->assertSame($lineSum, bcadd((string) $order->subtotal, '0', 2), "Subtotal lệch ở {$order->order_number}");
            $expectedGrand = bcadd(bcsub(bcsub((string) $order->subtotal, (string) $order->discount_total, 2), '0', 2), bcadd((string) $order->shipping_fee, (string) $order->tax_total, 2), 2);
            $this->assertSame($expectedGrand, bcadd((string) $order->grand_total, '0', 2), "Grand total lệch ở {$order->order_number}");

            foreach ($order->items as $item) {
                $this->assertNotEmpty($item->product_name_snapshot);
                $this->assertNotEmpty($item->sku_snapshot);
                $this->assertNotEmpty($item->color_name_snapshot);
                $this->assertNotEmpty($item->size_name_snapshot);
                $this->assertSame(
                    bcmul((string) $item->unit_price, (string) $item->quantity, 2),
                    bcadd((string) $item->line_total, '0', 2)
                );
            }

            $this->assertCount(1, $order->payments);
            $payment = $order->payments->first();
            $this->assertSame(bcadd((string) $order->grand_total, '0', 2), bcadd((string) $payment->amount, '0', 2));
            $this->assertSame('VND', $payment->currency);
            foreach ($payment->transactions as $tx) {
                $this->assertSame(bcadd((string) $payment->amount, '0', 2), bcadd((string) $tx->amount, '0', 2));
                $this->assertSame('VND', $tx->currency);
                $this->assertArrayNotHasKey('card_number', $tx->raw_payload ?? []);
                $this->assertArrayNotHasKey('cvv', $tx->raw_payload ?? []);
            }
            if ($order->couponUsage) {
                $this->assertSame(
                    bcadd((string) $order->discount_total, '0', 2),
                    bcadd((string) $order->couponUsage->discount_amount, '0', 2)
                );
            }

            $historyStatuses = $order->statusHistories->where('status_type', 'order')->pluck('to_status')->all();
            $this->assertSame('pending', $historyStatuses[0]);
            $this->assertSame($order->order_status, end($historyStatuses));
            if ($order->order_status === 'cancelled') {
                $this->assertNotContains('delivered', $historyStatuses);
                $this->assertSame(0, $order->shipments->whereIn('shipping_status', ['pending', 'shipped'])->count(), 'Đơn hủy không được có vận đơn active');
                $this->assertNotNull($order->cancelled_at);
            }
            foreach ($order->shipments as $shipment) {
                $this->assertNotEmpty($shipment->tracking_number);
                $shipmentHistory = $shipment->histories->pluck('to_status')->all();
                $this->assertSame($shipment->shipping_status, end($shipmentHistory));
                if ($shipment->shipping_status === 'delivered') {
                    $this->assertNotNull($shipment->delivered_at);
                    $this->assertNotNull($shipment->shipped_at);
                }
            }
        }

        // Đủ trạng thái thanh toán/giao dịch: chờ, thành công, thất bại, đang xử lý.
        $paymentStatuses = Payment::pluck('status')->unique()->all();
        foreach (['pending', 'paid', 'failed', 'processing'] as $status) {
            $this->assertContains($status, $paymentStatuses);
        }
        $txStatuses = PaymentTransaction::pluck('status')->unique()->all();
        foreach (['pending', 'success', 'failed', 'processing'] as $status) {
            $this->assertContains($status, $txStatuses);
        }
        $references = PaymentTransaction::selectRaw("CONCAT(gateway, ':', gateway_transaction_id) AS ref")->pluck('ref');
        $this->assertSame($references->count(), $references->unique()->count(), 'Reference giao dịch phải duy nhất');
        $trackings = Shipment::pluck('tracking_number');
        $this->assertSame($trackings->count(), $trackings->unique()->count(), 'Tracking phải duy nhất');

        // COD: đơn đang giao thu tiền khi giao, đơn đã giao đã thu đủ.
        $shippingOrder = $orders->firstWhere('order_status', 'shipping');
        $this->assertSame(
            bcadd((string) $shippingOrder->grand_total, '0', 2),
            bcadd((string) $shippingOrder->shipments->first()->cod_amount, '0', 2)
        );
        foreach ($orders->where('order_status', 'delivered') as $delivered) {
            $this->assertSame('paid', $delivered->payment_status);
            $this->assertSame('fulfilled', $delivered->fulfillment_status);
        }
        foreach (PaymentMethod::all() as $method) {
            $this->assertStringContainsString('chưa tích hợp thật', $method->description);
        }
    }

    public function test_coupons_reviews_carts_and_wishlists(): void
    {
        $this->seedAll();

        foreach (Coupon::with('usages')->get() as $coupon) {
            $this->assertSame($coupon->usages->count(), $coupon->used_count, "used_count lệch ở {$coupon->code}");
            if ($coupon->usage_limit !== null) {
                $this->assertLessThanOrEqual($coupon->usage_limit, $coupon->used_count);
            }
            foreach ($coupon->usages as $usage) {
                $this->assertTrue($usage->used_at->between($coupon->starts_at, $coupon->expires_at), "Mã {$coupon->code} bị dùng ngoài thời hạn");
                if ($coupon->usage_limit_per_user !== null && $usage->user_id) {
                    $this->assertLessThanOrEqual(
                        $coupon->usage_limit_per_user,
                        $coupon->usages->where('user_id', $usage->user_id)->count()
                    );
                }
            }
        }
        $this->assertSame('free_shipping', Coupon::where('code', 'FREESHIP')->value('discount_type'));
        $this->assertSame('fixed_amount', Coupon::where('code', 'NEWUSER50')->value('discount_type'));

        $reviews = ProductReview::with(['images', 'orderItem.order'])->get();
        $this->assertGreaterThanOrEqual(20, $reviews->count());
        $this->assertLessThanOrEqual(30, $reviews->count());
        $this->assertContains('approved', $reviews->pluck('status')->unique()->all());
        $this->assertContains('pending', $reviews->pluck('status')->unique()->all(), 'Phải có đánh giá chờ kiểm duyệt');
        $unverifiedPairs = [];
        foreach ($reviews as $review) {
            $this->assertBetween(1, 5, $review->rating);
            $this->assertNotEmpty($review->content);
            if ($review->is_verified_purchase) {
                $this->assertNotNull($review->orderItem, 'Verified phải gắn order_item');
                $this->assertSame($review->product_id, $review->orderItem->product_id);
                $this->assertSame($review->user_id, $review->orderItem->order->user_id, 'Verified phải là đơn của đúng khách');
            } else {
                $this->assertNull($review->order_item_id);
                $pair = $review->user_id.'-'.$review->product_id;
                $this->assertNotContains($pair, $unverifiedPairs, 'Trùng đánh giá khách–sản phẩm');
                $unverifiedPairs[] = $pair;
            }
            foreach ($review->images as $image) {
                $this->assertFileExists(public_path(ltrim($image->image_path, '/')));
            }
        }

        foreach (Cart::with('items')->get() as $cart) {
            $variantIds = $cart->items->pluck('product_variant_id');
            $this->assertSame($variantIds->count(), $variantIds->unique()->count(), 'Giỏ hàng trùng biến thể');
            foreach ($cart->items as $item) {
                $this->assertGreaterThan(0, $item->quantity);
                $this->assertGreaterThan(0, (float) $item->unit_price);
            }
        }
        foreach (Wishlist::with('items.variant')->get() as $wishlist) {
            $variantIds = $wishlist->items->pluck('product_variant_id');
            $this->assertSame($variantIds->count(), $variantIds->unique()->count(), 'Wishlist trùng biến thể');
            foreach ($wishlist->items as $item) {
                $this->assertSame($item->variant->product_id, $item->product_id);
            }
        }
    }

    public function test_no_orphan_foreign_keys(): void
    {
        $this->seedAll();

        $checks = [
            ['customer_profiles', 'user_id', 'users'], ['customer_addresses', 'user_id', 'users'],
            ['categories', 'parent_id', 'categories'], ['products', 'brand_id', 'brands'],
            ['product_categories', 'product_id', 'products'], ['product_categories', 'category_id', 'categories'],
            ['collection_products', 'collection_id', 'collections'], ['collection_products', 'product_id', 'products'],
            ['product_variants', 'product_id', 'products'], ['product_variants', 'color_id', 'colors'],
            ['product_variants', 'size_id', 'sizes'], ['product_images', 'product_id', 'products'],
            ['inventory', 'product_variant_id', 'product_variants'], ['inventory', 'warehouse_id', 'warehouses'],
            ['inventory_transactions', 'product_variant_id', 'product_variants'],
            ['carts', 'user_id', 'users'], ['cart_items', 'cart_id', 'carts'],
            ['cart_items', 'product_variant_id', 'product_variants'],
            ['wishlists', 'user_id', 'users'], ['wishlist_items', 'wishlist_id', 'wishlists'],
            ['wishlist_items', 'product_id', 'products'], ['wishlist_items', 'product_variant_id', 'product_variants'],
            ['orders', 'user_id', 'users'], ['orders', 'coupon_id', 'coupons'],
            ['orders', 'payment_method_id', 'payment_methods'], ['orders', 'shipping_method_id', 'shipping_methods'],
            ['order_items', 'order_id', 'orders'], ['order_items', 'product_id', 'products'],
            ['order_items', 'product_variant_id', 'product_variants'],
            ['order_addresses', 'order_id', 'orders'], ['order_status_histories', 'order_id', 'orders'],
            ['payments', 'order_id', 'orders'], ['payments', 'payment_method_id', 'payment_methods'],
            ['payment_transactions', 'payment_id', 'payments'],
            ['shipments', 'order_id', 'orders'], ['shipments', 'shipping_method_id', 'shipping_methods'],
            ['shipments', 'warehouse_id', 'warehouses'], ['shipment_histories', 'shipment_id', 'shipments'],
            ['coupon_usages', 'coupon_id', 'coupons'], ['coupon_usages', 'order_id', 'orders'],
            ['coupon_usages', 'user_id', 'users'],
            ['product_promotions', 'product_id', 'products'],
            ['product_reviews', 'product_id', 'products'], ['product_reviews', 'user_id', 'users'],
            ['product_reviews', 'order_item_id', 'order_items'],
            ['product_review_images', 'product_review_id', 'product_reviews'],
        ];
        foreach ($checks as [$table, $column, $parent]) {
            $orphans = DB::table($table)
                ->leftJoin("{$parent} as parent_table", 'parent_table.id', '=', "{$table}.{$column}")
                ->whereNotNull("{$table}.{$column}")
                ->whereNull('parent_table.id')
                ->count();
            $this->assertSame(0, $orphans, "FK mồ côi: {$table}.{$column} -> {$parent}.id");
        }
    }

    public function test_reseeding_is_idempotent_and_preserves_admin_password(): void
    {
        $this->seedAll();

        // Đổi mật khẩu admin rồi seed lại: không được ghi đè.
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $admin->forceFill(['password' => Hash::make('mat-khau-da-doi-trong-test')])->save();
        $hashBefore = $admin->fresh()->password;

        $tables = ['users', 'customer_profiles', 'customer_addresses', 'roles', 'permissions', 'categories', 'brands', 'colors', 'sizes', 'collections', 'products', 'product_categories', 'collection_products', 'product_variants', 'product_images', 'warehouses', 'inventory', 'inventory_transactions', 'carts', 'cart_items', 'wishlists', 'wishlist_items', 'coupons', 'coupon_usages', 'payment_methods', 'shipping_methods', 'orders', 'order_items', 'order_addresses', 'order_status_histories', 'payments', 'payment_transactions', 'shipments', 'shipment_histories', 'product_promotions', 'product_reviews', 'product_review_images', 'banners', 'pages', 'newsletters', 'settings'];
        $before = collect($tables)->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
        $inventoryBefore = Inventory::orderBy('id')->pluck('quantity_on_hand', 'id')->all();
        $couponUsedBefore = Coupon::pluck('used_count', 'code')->all();

        $this->seedAll();

        foreach ($before as $table => $count) {
            $this->assertSame($count, DB::table($table)->count(), "Seed lại làm thay đổi số dòng bảng {$table}");
        }
        $this->assertSame($hashBefore, User::where('email', 'admin@example.com')->value('password'));
        $this->assertSame($inventoryBefore, Inventory::orderBy('id')->pluck('quantity_on_hand', 'id')->all());
        $this->assertSame($couponUsedBefore, Coupon::pluck('used_count', 'code')->all());
    }

    public function test_production_guard_blocks_sample_seeders(): void
    {
        config(['app.env' => 'production']);

        try {
            (new DatabaseSeeder)->run();
            $this->fail('DatabaseSeeder phải bị chặn trên production');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('production', $e->getMessage());
        }

        try {
            (new CouponSeeder)->run();
            $this->fail('Seeder lẻ cũng phải bị chặn trên production');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('production', $e->getMessage());
        }
        $this->assertSame(0, Coupon::count());
    }

    public function test_factories_create_consistent_models_and_states(): void
    {
        $models = [
            User::class, CustomerProfile::class, CustomerAddress::class, Role::class, Permission::class,
            Category::class, Brand::class, Color::class, Size::class, Collection::class,
            Product::class, ProductVariant::class, ProductImage::class, Warehouse::class,
            Inventory::class, InventoryTransaction::class, Cart::class, CartItem::class,
            Wishlist::class, WishlistItem::class, Coupon::class, PaymentMethod::class,
            ShippingMethod::class, Order::class, OrderItem::class, OrderAddress::class,
            OrderStatusHistory::class, OrderNote::class, Payment::class, PaymentTransaction::class,
            Refund::class, Shipment::class, ShipmentHistory::class, CouponUsage::class,
            ProductPromotion::class, ProductReview::class, ProductReviewImage::class,
            Banner::class, Page::class, Newsletter::class, Setting::class, ActivityLog::class,
        ];
        foreach ($models as $model) {
            $instance = $model::factory()->create();
            $this->assertTrue($instance->exists, "Factory {$model} không tạo được bản ghi");
        }

        // SKU/slug/email không trùng khi tạo nhiều.
        $products = Product::factory()->count(3)->create();
        $this->assertSame(3, $products->pluck('sku')->unique()->count());
        $this->assertSame(3, $products->pluck('slug')->unique()->count());
        $users = User::factory()->count(3)->create();
        $this->assertSame(3, $users->pluck('email')->unique()->count());

        // States hợp lý.
        $this->assertSame('draft', Product::factory()->draft()->create()->status);
        $sale = Product::factory()->onSale()->create();
        $this->assertGreaterThan((float) $sale->price, (float) $sale->compare_at_price);
        $this->assertSame('free_shipping', Coupon::factory()->freeShipping()->create()->discount_type);
        $this->assertTrue(Coupon::factory()->expired()->create()->expires_at->isPast());
        $this->assertSame('delivered', Order::factory()->delivered()->create()->order_status);
        $this->assertSame('cancelled', Order::factory()->cancelled()->create()->order_status);
        $this->assertSame('paid', Payment::factory()->paid()->create()->status);
        $this->assertSame('failed', Payment::factory()->failed()->create()->status);
        $this->assertSame('processing', Payment::factory()->processing()->create()->status);
        $deliveredShipment = Shipment::factory()->delivered()->create();
        $this->assertNotNull($deliveredShipment->delivered_at);
        $this->assertSame(0, Inventory::factory()->outOfStock()->create()->quantity_available);
        $this->assertTrue(User::factory()->admin()->create()->hasRole('Super Admin'));
        $this->assertTrue(User::factory()->customer()->create()->hasRole('Customer'));

        // Quan hệ nhất quán: order item snapshot từ biến thể, wishlist khớp sản phẩm,
        // review verified gắn order_item của đúng khách/sản phẩm.
        $item = OrderItem::factory()->create();
        $this->assertSame($item->variant->product_id, $item->product_id);
        $this->assertSame($item->variant->sku, $item->sku_snapshot);
        $wishlistItem = WishlistItem::factory()->create();
        $this->assertSame($wishlistItem->variant->product_id, $wishlistItem->product_id);
        $review = ProductReview::factory()->verifiedPurchase()->create();
        $this->assertTrue($review->is_verified_purchase);
        $this->assertSame($review->product_id, $review->orderItem->product_id);
        $this->assertSame($review->user_id, $review->orderItem->order->user_id);
        $payment = Payment::factory()->create();
        $this->assertSame(
            bcadd((string) $payment->order->grand_total, '0', 2),
            bcadd((string) $payment->amount, '0', 2)
        );
    }

    private function assertBetween(int $min, int $max, int $value): void
    {
        $this->assertGreaterThanOrEqual($min, $value);
        $this->assertLessThanOrEqual($max, $value);
    }
}
