<?php
namespace Database\Seeders;
use App\Models\Brand;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Đúng 3 thương hiệu: VELNORA DAILY + 2 thương hiệu hư cấu cho dữ liệu mẫu. */
class BrandSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $brands = [
            ['VELNORA DAILY', 'velnora-daily', 'Thương hiệu thời trang nữ tối giản, thanh lịch, mặc đẹp mỗi ngày.', '/assets/logo-full.png'],
            ['Atelier An Nhiên', 'atelier-an-nhien', 'Thương hiệu hư cấu trong dữ liệu mẫu: thiết kế linen và cotton nhẹ nhàng, gần gũi.', '/assets/logo-mark.png'],
            ['Maison Thanh', 'maison-thanh', 'Thương hiệu hư cấu trong dữ liệu mẫu: phom dáng chỉn chu, màu trung tính sang trọng.', '/assets/logo-wordmark.png'],
        ];

        DB::transaction(function () use ($brands) {
            foreach ($brands as $i => [$name, $slug, $description, $logo]) {
                Brand::updateOrCreate(['slug' => $slug], [
                    'name' => $name, 'description' => $description, 'logo_path' => $logo,
                    'status' => 'active', 'sort_order' => $i + 1,
                ]);
            }
        });
    }
}
