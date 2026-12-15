<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Đúng 1 Super Admin mẫu: admin@example.com.
 *
 * Mật khẩu lấy từ env SEED_ADMIN_PASSWORD (hash khi lưu, không in ra).
 * Nếu env trống dùng giá trị dev placeholder ghi trong .env.example —
 * chỉ dùng local/dev, bắt buộc đổi trước production.
 * Seed lại KHÔNG ghi đè mật khẩu đã có.
 */
class AdminSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        DB::transaction(function () {
            $admin = User::firstOrCreate(
                ['email' => 'admin@example.com'],
                [
                    'name' => 'Quản trị viên VELNORA',
                    'phone' => '0901000001',
                    'password' => Hash::make(env('SEED_ADMIN_PASSWORD') ?: 'velnora-dev-admin-change-me'),
                    'status' => 'active',
                ]
            );

            // Cập nhật thông tin hiển thị nhưng tuyệt đối không đụng mật khẩu.
            $admin->fill([
                'name' => 'Quản trị viên VELNORA',
                'phone' => '0901000001',
                'status' => 'active',
            ]);
            if (! $admin->email_verified_at) {
                $admin->forceFill(['email_verified_at' => now()]);
            }
            $admin->save();

            if ($role = Role::where('name', 'Super Admin')->where('guard_name', 'web')->first()) {
                $admin->roles()->syncWithoutDetaching([$role->id]);
            }
        });
    }
}
