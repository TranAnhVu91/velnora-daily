<?php
namespace Database\Seeders;
use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** RBAC nội bộ: 7 role + 34 permission, chạy lại không trùng (updateOrCreate + sync). */
class RolePermissionSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        DB::transaction(function () {
            $permissions = [
                'products.view', 'products.create', 'products.update', 'products.delete',
                'products.restore', 'products.manage_variants', 'products.manage_images',
                'categories.manage', 'brands.manage', 'collections.manage', 'colors.manage', 'sizes.manage',
                'orders.view', 'orders.update', 'orders.cancel',
                'inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.transfer',
                'customers.view', 'customers.update',
                'payments.view', 'payments.refund', 'shipping.manage',
                'coupons.manage', 'reviews.moderate', 'content.manage',
                'reports.view', 'users.manage', 'roles.manage', 'settings.manage',
                // Giai đoạn 1 Admin Foundation: quyền vào khu vực quản trị.
                'dashboard.view',
                // Giai đoạn 2 Dashboard: xem số liệu doanh thu (tách khỏi dashboard.view).
                'dashboard.view_revenue',
                // Giai đoạn 9: xem nhật ký kiểm toán (Super Admin/Admin).
                'audit.view',
            ];
            foreach ($permissions as $name) {
                Permission::updateOrCreate(['name' => $name, 'guard_name' => 'web'], ['description' => $name]);
            }

            $roles = [
                'Super Admin' => $permissions,
                'Admin' => array_values(array_diff($permissions, ['roles.manage'])),
                'Product Manager' => ['dashboard.view', 'products.view', 'products.create', 'products.update', 'products.delete', 'products.restore', 'products.manage_variants', 'products.manage_images', 'categories.manage', 'brands.manage', 'collections.manage', 'colors.manage', 'sizes.manage', 'inventory.view', 'coupons.manage', 'reviews.moderate', 'content.manage', 'reports.view'],
                'Order Manager' => ['dashboard.view', 'dashboard.view_revenue', 'orders.view', 'orders.update', 'orders.cancel', 'customers.view', 'payments.view', 'shipping.manage', 'inventory.view', 'reports.view'],
                'Inventory Manager' => ['dashboard.view', 'inventory.view', 'inventory.manage', 'inventory.adjust', 'inventory.transfer', 'products.view', 'orders.view', 'reports.view'],
                'Customer Support' => ['dashboard.view', 'orders.view', 'customers.view', 'customers.update', 'reviews.moderate'],
                'Customer' => [],
            ];
            foreach ($roles as $name => $perms) {
                $role = Role::updateOrCreate(['name' => $name, 'guard_name' => 'web'], ['description' => $name]);
                $role->permissions()->sync(Permission::whereIn('name', $perms)->pluck('id'));
            }
        });
    }
}
