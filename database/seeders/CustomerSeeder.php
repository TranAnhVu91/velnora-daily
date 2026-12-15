<?php

namespace Database\Seeders;

use App\Models\CustomerAddress;
use App\Models\CustomerProfile;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Đúng 20 khách hàng mẫu tiếng Việt: mỗi khách có profile, ít nhất
 * 1 địa chỉ và đúng 1 địa chỉ mặc định; 8 khách đầu có thêm địa chỉ thứ hai.
 * Email/phone duy nhất. Mật khẩu mẫu từ env SEED_CUSTOMER_PASSWORD
 * (fallback placeholder dev trong .env.example), hash khi lưu,
 * seed lại không ghi đè mật khẩu.
 */
class CustomerSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $names = [
            'Nguyễn Thị Mai Anh', 'Trần Thu Hằng', 'Phạm Ngọc Linh', 'Lê Phương Thảo',
            'Hoàng Khánh Vy', 'Vũ Thanh Trúc', 'Đặng Mỹ Duyên', 'Bùi Thu Trang',
            'Đỗ Ngọc Anh', 'Ngô Phương Linh', 'Dương Khánh Linh', 'Lý Thu Hà',
            'Trịnh Ngọc Mai', 'Phan Thanh Hằng', 'Võ Mỹ Linh', 'Huỳnh Phương Anh',
            'Chu Ngọc Trâm', 'Tạ Thanh Vân', 'Lưu Khánh Ngọc', 'Mai Phương Chi',
        ];

        // [tỉnh/thành, quận/huyện, phường/xã, đường]
        $places = [
            ['Hà Nội', 'Quận Cầu Giấy', 'Phường Dịch Vọng', 'đường Xuân Thủy'],
            ['TP. Hồ Chí Minh', 'Quận 1', 'Phường Bến Nghé', 'đường Lê Lợi'],
            ['Đà Nẵng', 'Quận Hải Châu', 'Phường Thạch Thang', 'đường Trần Phú'],
            ['Hải Phòng', 'Quận Ngô Quyền', 'Phường Máy Tơ', 'đường Lê Hồng Phong'],
            ['Cần Thơ', 'Quận Ninh Kiều', 'Phường Tân An', 'đường Nguyễn Trãi'],
            ['Hà Nội', 'Quận Đống Đa', 'Phường Láng Hạ', 'đường Thái Hà'],
            ['TP. Hồ Chí Minh', 'Quận 3', 'Phường Võ Thị Sáu', 'đường Nguyễn Đình Chiểu'],
            ['Bình Dương', 'TP. Thủ Dầu Một', 'Phường Phú Cường', 'đại lộ Bình Dương'],
        ];

        $passwordHash = Hash::make(env('SEED_CUSTOMER_PASSWORD') ?: 'velnora-dev-customer-change-me');
        $customerRole = Role::where('name', 'Customer')->where('guard_name', 'web')->first();

        DB::transaction(function () use ($names, $places, $passwordHash, $customerRole) {
            foreach ($names as $i => $name) {
                $n = $i + 1;
                $email = sprintf('khach%02d@example.com', $n);
                $phone = sprintf('0912%06d', $n);

                $user = User::firstOrCreate(['email' => $email], [
                    'name' => $name, 'phone' => $phone,
                    'password' => $passwordHash, 'status' => 'active',
                ]);
                $user->fill(['name' => $name, 'phone' => $phone, 'status' => 'active']);
                if (! $user->email_verified_at) {
                    $user->forceFill(['email_verified_at' => now()]);
                }
                $user->save();

                if ($customerRole) {
                    $user->roles()->syncWithoutDetaching([$customerRole->id]);
                }

                $parts = explode(' ', $name);
                CustomerProfile::updateOrCreate(['user_id' => $user->id], [
                    'first_name' => implode(' ', array_slice($parts, 1)),
                    'last_name' => $parts[0],
                    'date_of_birth' => sprintf('%04d-%02d-%02d', 1992 + ($i % 12), ($i % 12) + 1, ($i % 27) + 1),
                    'gender' => 'female',
                    'avatar_path' => null,
                    'preferences' => [
                        'locale' => 'vi', 'currency' => 'VND',
                        'newsletter' => $i % 3 !== 2,
                        'size' => ['S', 'M', 'L'][$i % 3],
                    ],
                ]);

                [$province, $district, $ward, $street] = $places[$i % count($places)];
                CustomerAddress::updateOrCreate(
                    ['user_id' => $user->id, 'label' => 'Nhà riêng'],
                    [
                        'recipient_name' => $name, 'phone' => $phone,
                        'province' => $province, 'district' => $district, 'ward' => $ward,
                        'address_line' => 'Số '.(12 + $i * 3).', '.$street.' (địa chỉ mẫu)',
                        'postal_code' => null, 'country_code' => 'VN', 'is_default' => true,
                    ]
                );

                // 8 khách đầu có thêm địa chỉ công ty (không mặc định).
                if ($i < 8) {
                    [$p2, $d2, $w2, $s2] = $places[($i + 3) % count($places)];
                    CustomerAddress::updateOrCreate(
                        ['user_id' => $user->id, 'label' => 'Công ty'],
                        [
                            'recipient_name' => $name, 'phone' => $phone,
                            'province' => $p2, 'district' => $d2, 'ward' => $w2,
                            'address_line' => 'Tầng '.(2 + $i).', số '.(45 + $i * 5).', '.$s2.' (địa chỉ mẫu)',
                            'postal_code' => null, 'country_code' => 'VN', 'is_default' => false,
                        ]
                    );
                }
            }
        });
    }
}
