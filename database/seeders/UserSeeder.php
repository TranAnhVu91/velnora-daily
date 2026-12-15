<?php
namespace Database\Seeders;
use App\Models\CustomerAddress;
use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use App\Models\Wishlist;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Tài khoản dev/mẫu. Mật khẩu dev ghi trong README mục "Tài khoản seed dev"
 * — chỉ dùng local, bắt buộc đổi trước khi lên production.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Velnora@2026Dev');
        $staff = [
            ['Super Admin VELNORA', 'superadmin@velnora.local', '0901000001', 'Super Admin'],
            ['Admin VELNORA', 'admin@velnora.local', '0901000002', 'Admin'],
            ['Quản lý sản phẩm', 'product@velnora.local', '0901000003', 'Product Manager'],
            ['Quản lý đơn hàng', 'orders@velnora.local', '0901000004', 'Order Manager'],
            ['Quản lý kho', 'inventory@velnora.local', '0901000005', 'Inventory Manager'],
            ['Chăm sóc khách hàng', 'support@velnora.local', '0901000006', 'Customer Support'],
        ];
        foreach ($staff as [$name, $email, $phone, $roleName]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'phone' => $phone, 'password' => $password,
                'status' => 'active', 'email_verified_at' => now(),
            ]);
            if ($role = Role::where('name', $roleName)->first()) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
        }

        $customers = [
            ['Nguyễn Thị Mai Anh', 'khach1@example.com', '0912000001', 'Hà Nội', 'Quận Cầu Giấy', 'Phường Dịch Vọng', 'Số 12, đường Xuân Thủy (địa chỉ mẫu)'],
            ['Trần Thu Hằng', 'khach2@example.com', '0912000002', 'TP. Hồ Chí Minh', 'Quận 1', 'Phường Bến Nghé', 'Số 34, đường Lê Lợi (địa chỉ mẫu)'],
        ];
        foreach ($customers as [$name, $email, $phone, $province, $district, $ward, $line]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name, 'phone' => $phone, 'password' => $password,
                'status' => 'active', 'email_verified_at' => now(),
            ]);
            if ($role = Role::where('name', 'Customer')->first()) {
                $user->roles()->syncWithoutDetaching([$role->id]);
            }
            CustomerProfile::updateOrCreate(['user_id' => $user->id], ['preferences' => ['locale' => 'vi', 'currency' => 'VND']]);
            CustomerAddress::updateOrCreate(
                ['user_id' => $user->id, 'label' => 'Nhà riêng'],
                ['recipient_name' => $name, 'phone' => $phone, 'province' => $province,
                 'district' => $district, 'ward' => $ward, 'address_line' => $line,
                 'country_code' => 'VN', 'is_default' => true]
            );
            Wishlist::firstOrCreate(['user_id' => $user->id, 'name' => 'default']);
        }
    }
}
