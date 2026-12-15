<?php
namespace Database\Seeders;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;

/** Wrapper giữ tương thích tên cũ: banner + trang + newsletter + settings. */
class PageBannerNewsletterSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $this->call([
            BannerSeeder::class,
            PageSeeder::class,
            NewsletterSeeder::class,
            SettingSeeder::class,
        ]);
    }
}
