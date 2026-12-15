<?php
namespace Database\Seeders;
use App\Models\Category;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Đúng 10 danh mục: Áo nữ (cha của Áo sơ mi/Áo kiểu), Đầm, Váy
 * (cha của Chân váy), Quần nữ (cha của Quần jeans), Áo khoác, Phụ kiện.
 */
class CategorySeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        // [tên, slug, slug cha, mô tả, ảnh asset thật]
        $categories = [
            ['Áo nữ', 'ao-nu', null, 'Các thiết kế áo nữ tối giản, thanh lịch cho mọi ngày.', '/assets/p-shirt.jpg'],
            ['Áo sơ mi', 'ao-so-mi', 'ao-nu', 'Sơ mi phom chuẩn, chất liệu thoáng mát cho công sở và thường ngày.', '/assets/p-shirt2.jpg'],
            ['Áo kiểu', 'ao-kieu', 'ao-nu', 'Áo kiểu nữ tính, dễ phối cùng chân váy và quần tây.', '/assets/p-knit.jpg'],
            ['Đầm', 'dam', null, 'Đầm midi và đầm dáng dài thanh lịch, tôn dáng nhẹ nhàng.', '/assets/p-silk.jpg'],
            ['Váy', 'vay', null, 'Váy nữ tối giản với phom dáng mềm mại, dễ ứng dụng.', '/assets/p-black.jpg'],
            ['Chân váy', 'chan-vay', 'vay', 'Chân váy xếp ly, bút chì và denim cho nhiều phong cách.', '/assets/p-skirt.jpg'],
            ['Quần nữ', 'quan-nu', null, 'Quần tây, quần ống rộng và culottes lưng cao tôn dáng.', '/assets/p-trousers.jpg'],
            ['Quần jeans', 'quan-jeans', 'quan-nu', 'Quần jeans ống suông, lưng cao với chất denim bền đẹp.', '/assets/p-linen2.jpg'],
            ['Áo khoác', 'ao-khoac', null, 'Trench coat và blazer phom suông sang trọng, vượt thời gian.', '/assets/p-trench.jpg'],
            ['Phụ kiện', 'phu-kien', null, 'Khăn lụa, túi tote và thắt lưng hoàn thiện set đồ tối giản.', '/assets/editorial.jpg'],
        ];

        DB::transaction(function () use ($categories) {
            $ids = [];
            foreach ($categories as $i => [$name, $slug, $parentSlug, $description, $image]) {
                $category = Category::updateOrCreate(['slug' => $slug], [
                    'parent_id' => $parentSlug ? ($ids[$parentSlug] ?? Category::where('slug', $parentSlug)->value('id')) : null,
                    'name' => $name, 'description' => $description, 'image_path' => $image,
                    'status' => 'active', 'sort_order' => $i + 1,
                    'meta_title' => $name.' | VELNORA DAILY',
                    'meta_description' => $description,
                ]);
                $ids[$slug] = $category->id;
            }
        });
    }
}
