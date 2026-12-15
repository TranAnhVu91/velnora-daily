<?php
namespace Database\Seeders;
use App\Models\Color;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Đúng 10 màu theo palette Minimalist Luxury. */
class ColorSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $colors = [
            ['Ivory', 'ivory', '#F7F4EF'], ['Beige', 'beige', '#E5DDD2'],
            ['Taupe', 'taupe', '#B6A697'], ['Black', 'black', '#171717'],
            ['White', 'white', '#FFFFFF'], ['Brown', 'brown', '#6B4A36'],
            ['Grey', 'grey', '#8A8A8A'], ['Navy', 'navy', '#24344E'],
            ['Cream', 'cream', '#F3EAD8'], ['Olive', 'olive', '#6B7250'],
        ];

        DB::transaction(function () use ($colors) {
            foreach ($colors as $i => [$name, $slug, $hex]) {
                Color::updateOrCreate(['slug' => $slug], [
                    'name' => $name, 'hex_code' => $hex,
                    'sort_order' => $i + 1, 'is_active' => true,
                ]);
            }
        });
    }
}
