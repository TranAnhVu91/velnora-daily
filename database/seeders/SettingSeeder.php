<?php
namespace Database\Seeders;
use App\Models\Setting;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Cấu hình công khai/không bí mật của cửa hàng mẫu. */
class SettingSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $settings = [
            ['store.name', 'VELNORA DAILY', 'general', 'string', true, 'Tên cửa hàng'],
            ['store.currency', 'VND', 'general', 'string', true, 'Đơn vị tiền tệ'],
            ['store.locale', 'vi', 'general', 'string', true, 'Ngôn ngữ giao diện'],
            ['shipping.standard_fee', '35000', 'shipping', 'integer', true, 'Phí giao tiêu chuẩn mẫu (chờ chốt)'],
            ['shipping.free_threshold', '1500000', 'shipping', 'integer', true, 'Ngưỡng miễn phí giao mẫu (chờ chốt)'],
            ['catalog.sizes_sold', 'XS,S,M,L,XL', 'catalog', 'string', true, 'Hệ size bán'],
        ];

        DB::transaction(function () use ($settings) {
            foreach ($settings as [$key, $value, $group, $type, $public, $description]) {
                Setting::updateOrCreate(['key' => $key], [
                    'value' => $value, 'group' => $group, 'type' => $type,
                    'is_public' => $public, 'description' => $description,
                ]);
            }
        });
    }
}
