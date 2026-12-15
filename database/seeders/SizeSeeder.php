<?php
namespace Database\Seeders;
use App\Models\Size;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Đúng 5 size XS/S/M/L/XL. */
class SizeSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        DB::transaction(function () {
            foreach (['XS', 'S', 'M', 'L', 'XL'] as $i => $code) {
                Size::updateOrCreate(['code' => $code], [
                    'name' => $code, 'sort_order' => $i + 1, 'is_active' => true,
                ]);
            }
        });
    }
}
