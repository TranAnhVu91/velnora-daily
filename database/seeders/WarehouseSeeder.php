<?php
namespace Database\Seeders;
use App\Models\Warehouse;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** 1 kho chính mẫu (địa chỉ chờ xác nhận trước vận hành thật). */
class WarehouseSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        DB::transaction(function () {
            Warehouse::updateOrCreate(['code' => 'KHO-CHINH'], [
                'name' => 'Kho chính VELNORA DAILY',
                'address' => 'Địa chỉ kho mẫu — chờ xác nhận',
                'province' => 'Hà Nội', 'phone' => '0901000009',
                'status' => 'active', 'is_default' => true,
            ]);
        });
    }
}
