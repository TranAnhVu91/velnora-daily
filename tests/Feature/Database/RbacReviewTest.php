<?php

namespace Tests\Feature\Database;

use App\Models\ProductReview;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;

class RbacReviewTest extends DatabaseTestCase
{
    private function userWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $role = Role::where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role->id);

        return $user->fresh();
    }

    public function test_product_manager_permissions_are_scoped(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $manager = $this->userWithRole('Product Manager');

        $this->assertTrue($manager->hasRole('Product Manager'));
        $this->assertTrue($manager->hasPermissionTo('products.view'));
        $this->assertTrue($manager->hasPermissionTo('products.update'));
        $this->assertTrue($manager->hasPermissionTo('products.delete'));
        // Ngoài phạm vi sản phẩm: không có quyền đơn hàng / thanh toán / vai trò.
        $this->assertFalse($manager->hasPermissionTo('orders.view'));
        $this->assertFalse($manager->hasPermissionTo('orders.update'));
        $this->assertFalse($manager->hasPermissionTo('orders.cancel'));
        $this->assertFalse($manager->hasPermissionTo('payments.refund'));
        $this->assertFalse($manager->hasPermissionTo('roles.manage'));
    }

    public function test_inventory_manager_permissions_are_scoped(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $manager = $this->userWithRole('Inventory Manager');
        $productManager = $this->userWithRole('Product Manager');

        foreach (['inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.transfer'] as $permission) {
            $this->assertTrue($manager->hasPermissionTo($permission), "Inventory Manager phải có {$permission}");
        }
        // Product/Order Manager chỉ xem tồn, không điều chỉnh/chuyển kho.
        $this->assertTrue($productManager->hasPermissionTo('inventory.view'));
        $this->assertFalse($productManager->hasPermissionTo('inventory.adjust'));
        $this->assertFalse($productManager->hasPermissionTo('inventory.transfer'));
        $this->assertFalse($manager->hasPermissionTo('roles.manage'));
    }

    public function test_super_admin_has_all_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $admin = $this->userWithRole('Super Admin');

        foreach (['products.update', 'orders.view', 'orders.cancel', 'payments.refund',
            'inventory.manage', 'users.manage', 'roles.manage', 'settings.manage'] as $permission) {
            $this->assertTrue($admin->hasPermissionTo($permission), "Super Admin phải có {$permission}");
        }
    }

    public function test_customer_and_roleless_user_have_no_admin_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $customer = $this->userWithRole('Customer');
        $roleless = User::factory()->create();

        foreach (['products.update', 'orders.view', 'orders.update', 'inventory.manage',
            'users.manage', 'settings.manage'] as $permission) {
            $this->assertFalse($customer->hasPermissionTo($permission), "Customer không được có {$permission}");
            $this->assertFalse($roleless->hasPermissionTo($permission), "User không role không được có {$permission}");
        }
    }

    public function test_role_permission_seeder_is_idempotent(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $roles = Role::count();
        $permissions = \App\Models\Permission::count();

        $this->seed(RolePermissionSeeder::class);

        $this->assertSame($roles, Role::count());
        $this->assertSame($permissions, \App\Models\Permission::count());
        $this->assertSame(7, $roles);
        // 34 = 27 (module Product) + inventory.adjust/transfer + dashboard.view + dashboard.view_revenue + colors/sizes.manage + audit.view
        $this->assertSame(34, $permissions);
    }

    public function test_review_rating_outside_1_to_5_is_rejected_by_check(): void
    {
        ['product' => $product] = $this->sellableVariant();
        $user = User::factory()->create();

        foreach ([0, 6] as $rating) {
            try {
                ProductReview::create([
                    'product_id' => $product->id,
                    'user_id' => $user->id,
                    'rating' => $rating,
                    'content' => 'Đánh giá test',
                    'status' => 'pending',
                ]);
                $this->fail("Rating {$rating} phải bị CHECK chặn");
            } catch (QueryException) {
                $this->assertSame(0, ProductReview::count());
            }
        }
    }

    public function test_only_one_review_per_order_item(): void
    {
        ['product' => $product, 'variant' => $variant] = $this->sellableVariant(stock: 10);
        $user = User::factory()->create();
        $order = $this->placeOrder($variant, 1, ['user_id' => $user->id]);
        $orderItem = $order->items->first();

        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_item_id' => $orderItem->id,
            'rating' => 5,
            'title' => 'Rất đẹp',
            'content' => 'Chất vải tốt, phom chuẩn.',
            'status' => 'approved',
            'is_verified_purchase' => true,
        ]);
        $this->assertSame($review->id, $orderItem->fresh()->review->id);

        $this->expectException(QueryException::class);
        ProductReview::create([
            'product_id' => $product->id,
            'user_id' => $user->id,
            'order_item_id' => $orderItem->id,
            'rating' => 4,
            'content' => 'Đánh giá trùng dòng đơn',
            'status' => 'pending',
        ]);
    }
}
