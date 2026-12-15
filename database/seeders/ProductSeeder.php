<?php

namespace Database\Seeders;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPromotion;
use App\Models\ProductVariant;
use App\Models\Size;
use Database\Seeders\Concerns\GuardsSampleData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Đúng 30 sản phẩm nữ Minimalist Luxury tiếng Việt.
 *
 * - Mỗi sản phẩm: thương hiệu + danh mục chính (pivot, is_primary),
 *   danh mục cha kèm theo nếu có, bộ sưu tập qua pivot, mô tả ngắn/dài,
 *   chất liệu, hướng dẫn bảo quản, giá VND nguyên, giá gạch > giá bán
 *   khi giảm giá (kèm product_promotions).
 * - Mỗi sản phẩm 3–5 ảnh từ asset thật public/assets, đúng 1 ảnh chính.
 * - Mỗi sản phẩm 4–12 biến thể màu × size, SKU duy nhất dạng
 *   [MÃ SP]-[MÃ MÀU]-[SIZE] (ví dụ VDN-P01-BEI-M), không trùng tổ hợp.
 * - Có sản phẩm mới (published_at gần — New Arrivals lấy theo ngày xuất bản), nổi bật/bán chạy
 *   (is_featured — schema không có cột bestseller riêng), giảm giá,
 *   chưa xuất bản (status=draft, published_at=null) và hết hàng
 *   (tồn kho = 0 ở InventorySeeder, không dùng status thay tồn).
 * - Tồn kho do InventorySeeder nhập qua InventoryService.
 *
 * Điều kiện tiên quyết: Brand/Category/Color/Size/Collection seeders.
 */
class ProductSeeder extends Seeder
{
    use GuardsSampleData;

    public function run(): void
    {
        $this->guardSampleData();

        $brands = Brand::pluck('id', 'slug');
        $categories = Category::pluck('id', 'slug');
        $collections = Collection::pluck('id', 'slug');
        $colors = Color::pluck('id', 'slug');
        $sizes = Size::pluck('id', 'code');
        foreach (['velnora-daily', 'atelier-an-nhien', 'maison-thanh'] as $slug) {
            if (! isset($brands[$slug])) {
                throw new RuntimeException("Thiếu thương hiệu {$slug}. Hãy chạy BrandSeeder (và các seeder danh mục/màu/size/bộ sưu tập) trước ProductSeeder.");
            }
        }

        foreach (['everyday-essentials', 'minimalist-office', 'casual-elegance', 'timeless-collection'] as $slug) {
            if (! isset($collections[$slug])) {
                throw new RuntimeException("Thiếu bộ sưu tập {$slug}. Hãy chạy CollectionSeeder trước ProductSeeder.");
            }
        }

        $brandPrefix = ['velnora-daily' => 'VDN', 'atelier-an-nhien' => 'AAN', 'maison-thanh' => 'MST'];
        $colorCode = [
            'ivory' => 'IVO', 'beige' => 'BEI', 'taupe' => 'TAU', 'black' => 'BLK',
            'white' => 'WHT', 'brown' => 'BRN', 'grey' => 'GRY', 'navy' => 'NVY',
            'cream' => 'CRM', 'olive' => 'OLV',
        ];
        $parentOf = ['ao-so-mi' => 'ao-nu', 'ao-kieu' => 'ao-nu', 'chan-vay' => 'vay', 'quan-jeans' => 'quan-nu'];

        // Ảnh phụ xoay vòng từ asset thật để mỗi sản phẩm có 3–5 ảnh khác nhau.
        $imagePool = [
            '/assets/p-shirt.jpg', '/assets/p-skirt.jpg', '/assets/p-blazer.jpg',
            '/assets/p-silk.jpg', '/assets/p-knit.jpg', '/assets/p-trousers.jpg',
            '/assets/p-black.jpg', '/assets/p-linen.jpg', '/assets/editorial.jpg',
            '/assets/col-essentials.jpg', '/assets/col-everyday.jpg', '/assets/col-timeless.jpg',
        ];

        // [mã, tên, danh mục, thương hiệu, giá, giá gạch, chất liệu, màu[], size[], bộ sưu tập[], nổi bật, trạng thái, ngày xuất bản, ảnh chính]
        $products = [
            ['P01', 'Áo Khoác Trench Dáng Dài Beige', 'ao-khoac', 'velnora-daily', 2890000, 3400000, 'Cotton pha', ['beige', 'brown'], ['S', 'M', 'L'], ['timeless-collection', 'everyday-essentials'], true, 'active', '2026-11-20 09:00:00', '/assets/p-trench.jpg'],
            ['P02', 'Blazer Beige Phom Suông', 'ao-khoac', 'velnora-daily', 1990000, null, 'Len pha', ['beige', 'taupe', 'black'], ['S', 'M', 'L'], ['minimalist-office', 'everyday-essentials'], false, 'active', '2026-11-20 09:00:00', '/assets/p-blazer.jpg'],
            ['P03', 'Đầm Lụa Hai Dây Ivory', 'dam', 'velnora-daily', 1690000, 1990000, 'Lụa tơ tằm', ['ivory', 'taupe'], ['S', 'M', 'L'], ['timeless-collection', 'casual-elegance'], false, 'active', '2026-11-22 09:00:00', '/assets/p-silk.jpg'],
            ['P04', 'Áo Len Dệt Kim Kem', 'ao-kieu', 'velnora-daily', 1290000, null, 'Len & sợi tự nhiên', ['cream', 'taupe'], ['XS', 'S', 'M', 'L'], ['everyday-essentials', 'casual-elegance'], false, 'active', '2026-11-22 09:00:00', '/assets/knit-alt.jpg'],
            ['P05', 'Áo Len Cổ Lọ Trắng Kem', 'ao-kieu', 'velnora-daily', 1190000, 1390000, 'Viscose pha', ['ivory', 'black'], ['S', 'M', 'L'], ['everyday-essentials', 'minimalist-office'], false, 'active', '2026-11-24 09:00:00', '/assets/p-turtle.jpg'],
            ['P06', 'Sơ Mi Poplin Trắng Oversize', 'ao-so-mi', 'velnora-daily', 990000, null, 'Cotton', ['white', 'beige', 'cream'], ['XS', 'S', 'M', 'L'], ['everyday-essentials', 'minimalist-office'], false, 'active', '2026-12-10 09:00:00', '/assets/p-shirt.jpg'],
            ['P07', 'Chân Váy Xếp Ly Taupe', 'chan-vay', 'velnora-daily', 1190000, null, 'Sợi tái chế', ['taupe', 'cream'], ['S', 'M', 'L'], ['timeless-collection', 'casual-elegance'], false, 'active', '2026-11-24 09:00:00', '/assets/p-skirt.jpg'],
            ['P08', 'Đầm Đen Tối Giản Cổ Tròn', 'dam', 'velnora-daily', 2190000, null, 'Len pha', ['black'], ['XS', 'S', 'M', 'L'], ['timeless-collection', 'minimalist-office'], true, 'active', '2026-11-18 09:00:00', '/assets/p-black.jpg'],
            ['P09', 'Áo Linen Beige Cổ V', 'ao-kieu', 'atelier-an-nhien', 890000, 1090000, 'Linen', ['beige', 'white'], ['S', 'M', 'L'], ['casual-elegance'], false, 'active', '2026-12-11 09:00:00', '/assets/p-linen.jpg'],
            ['P10', 'Quần Ống Rộng Linen', 'quan-nu', 'velnora-daily', 1090000, null, 'Linen pha', ['beige', 'white', 'olive'], ['S', 'M', 'L'], ['everyday-essentials', 'casual-elegance'], false, 'active', '2026-11-26 09:00:00', '/assets/p-trousers.jpg'],
            ['P11', 'Áo Khoác Cổ Đứng Signature', 'ao-khoac', 'velnora-daily', 3190000, null, 'Cotton', ['ivory', 'beige'], ['S', 'M', 'L'], ['timeless-collection'], true, 'active', '2026-12-12 09:00:00', '/assets/col-new.jpg'],
            ['P12', 'Đầm Lụa Champagne Dáng Dài', 'dam', 'maison-thanh', 1890000, null, 'Lụa pha', ['cream', 'ivory'], ['S', 'M', 'L'], ['timeless-collection', 'casual-elegance'], false, 'active', '2026-11-26 09:00:00', '/assets/col-everyday.jpg'],
            ['P13', 'Sơ Mi Lụa Cổ Đức Ivory', 'ao-so-mi', 'velnora-daily', 1290000, 1590000, 'Lụa pha', ['ivory', 'white'], ['S', 'M', 'L', 'XL'], ['minimalist-office', 'timeless-collection'], true, 'active', '2026-11-28 09:00:00', '/assets/p-shirt2.jpg'],
            ['P14', 'Sơ Mi Kẻ Sọc Mảnh Xanh Navy', 'ao-so-mi', 'atelier-an-nhien', 890000, null, 'Cotton poplin', ['navy', 'white'], ['S', 'M', 'L'], ['minimalist-office', 'everyday-essentials'], false, 'active', '2026-12-05 09:00:00', '/assets/p-shirt.jpg'],
            ['P15', 'Áo Kiểu Tay Phồng Cổ Vuông', 'ao-kieu', 'maison-thanh', 790000, 990000, 'Voan pha', ['cream', 'olive'], ['S', 'M', 'L'], ['casual-elegance'], false, 'active', '2026-12-11 09:00:00', '/assets/p-silk2.jpg'],
            ['P16', 'Đầm Midi Thắt Eo Beige', 'dam', 'velnora-daily', 1790000, null, 'Viscose pha', ['beige', 'taupe', 'olive'], ['S', 'M', 'L'], ['minimalist-office', 'timeless-collection'], true, 'active', '2026-11-28 09:00:00', '/assets/editorial.jpg'],
            ['P17', 'Đầm Sơ Mi Dáng Suông Trắng', 'dam', 'atelier-an-nhien', 1490000, 1790000, 'Cotton pha', ['white', 'beige'], ['S', 'M', 'L'], ['everyday-essentials', 'minimalist-office'], false, 'active', '2026-11-30 09:00:00', '/assets/p-shirt2.jpg'],
            ['P18', 'Váy Hai Dây Satin Đen', 'vay', 'maison-thanh', 1190000, null, 'Satin pha', ['black', 'taupe'], ['S', 'M', 'L'], ['casual-elegance', 'timeless-collection'], false, 'active', '2026-11-30 09:00:00', '/assets/p-black2.jpg'],
            ['P19', 'Váy Midi Xếp Nếp Cream', 'vay', 'velnora-daily', 1290000, 1490000, 'Chiffon pha', ['cream', 'beige'], ['XS', 'S', 'M', 'L'], ['casual-elegance'], false, 'active', '2026-12-10 09:00:00', '/assets/p-skirt2.jpg'],
            ['P20', 'Váy Chữ A Dáng Ngắn Taupe', 'vay', 'atelier-an-nhien', 990000, null, 'Tweed pha', ['taupe', 'brown'], ['S', 'M', 'L'], ['minimalist-office', 'casual-elegance'], false, 'active', '2026-12-02 09:00:00', '/assets/p-skirt.jpg'],
            ['P21', 'Chân Váy Bút Chì Công Sở Đen', 'chan-vay', 'velnora-daily', 890000, null, 'Polyester pha viscose', ['black', 'grey', 'navy'], ['S', 'M', 'L'], ['minimalist-office', 'everyday-essentials'], true, 'active', '2026-11-20 09:00:00', '/assets/p-black.jpg'],
            ['P22', 'Chân Váy Denim Dáng Dài', 'chan-vay', 'maison-thanh', 1090000, 1290000, 'Denim cotton', ['navy', 'grey'], ['S', 'M', 'L'], ['casual-elegance', 'everyday-essentials'], false, 'active', '2026-12-02 09:00:00', '/assets/p-trousers.jpg'],
            ['P23', 'Quần Tây Ống Đứng Đen', 'quan-nu', 'velnora-daily', 990000, null, 'Vải âu pha', ['black', 'grey'], ['S', 'M', 'L', 'XL'], ['minimalist-office', 'everyday-essentials'], true, 'active', '2026-11-18 09:00:00', '/assets/p-trousers.jpg'],
            ['P24', 'Quần Culottes Lưng Cao Cream', 'quan-nu', 'atelier-an-nhien', 890000, 1090000, 'Linen pha', ['cream', 'beige'], ['S', 'M', 'L'], ['casual-elegance', 'minimalist-office'], false, 'active', '2026-12-04 09:00:00', '/assets/p-linen2.jpg'],
            ['P25', 'Quần Jeans Ống Suông Xanh Đậm', 'quan-jeans', 'velnora-daily', 1190000, null, 'Denim cotton', ['navy', 'black'], ['S', 'M', 'L'], ['everyday-essentials', 'casual-elegance'], false, 'active', '2026-12-04 09:00:00', '/assets/p-trousers.jpg'],
            ['P26', 'Quần Jeans Lưng Cao Màu Xám', 'quan-jeans', 'maison-thanh', 1090000, 1390000, 'Denim co giãn', ['grey', 'navy'], ['XS', 'S', 'M', 'L'], ['casual-elegance'], true, 'active', '2026-12-12 09:00:00', '/assets/p-black2.jpg'],
            ['P27', 'Khăn Lụa Vuông Họa Tiết Tối Giản', 'phu-kien', 'velnora-daily', 390000, null, 'Lụa pha', ['cream', 'taupe', 'olive'], ['S', 'M'], ['timeless-collection', 'casual-elegance'], false, 'active', '2026-12-06 09:00:00', '/assets/p-silk.jpg'],
            // Hết hàng qua tồn kho = 0 (InventorySeeder), status vẫn active.
            ['P28', 'Túi Tote Vải Canvas Beige', 'phu-kien', 'atelier-an-nhien', 590000, 790000, 'Canvas cotton', ['beige', 'cream'], ['S', 'M'], ['everyday-essentials', 'casual-elegance'], false, 'active', '2026-12-06 09:00:00', '/assets/col-essentials.jpg'],
            // Chưa xuất bản.
            ['P29', 'Thắt Lưng Da Mảnh Nâu', 'phu-kien', 'maison-thanh', 490000, null, 'Da tổng hợp cao cấp', ['brown', 'black'], ['S', 'M', 'L'], ['everyday-essentials', 'minimalist-office'], false, 'draft', null, '/assets/editorial.jpg'],
            ['P30', 'Đầm Dạ Hội Tối Giản Cổ Yếm', 'dam', 'velnora-daily', 2490000, null, 'Satin pha', ['black', 'ivory'], ['S', 'M', 'L'], [], false, 'draft', null, '/assets/p-black2.jpg'],
        ];

        DB::transaction(function () use ($products, $brands, $categories, $collections, $colors, $sizes, $brandPrefix, $colorCode, $parentOf, $imagePool) {
            foreach ($products as $index => [$code, $name, $categorySlug, $brandSlug, $price, $compareAt, $material, $colorSlugs, $sizeCodes, $collectionSlugs, $featured, $status, $publishedAt, $primaryImage]) {
                $productSku = $brandPrefix[$brandSlug].'-'.$code;
                $product = Product::updateOrCreate(['sku' => $productSku], [
                    'brand_id' => $brands[$brandSlug],
                    'name' => $name,
                    'slug' => Str::slug($name),
                    'short_description' => $name.' — thiết kế tinh giản, thanh lịch, dễ ứng dụng mỗi ngày.',
                    'description' => $name.' thuộc dòng thời trang nữ Minimalist Luxury: phom dáng thanh lịch, '
                        .'bảng màu trung tính dễ phối đồ, chất liệu '.$material.' thoáng nhẹ và giữ phom tốt. '
                        .'Phù hợp đi làm, dạo phố và những cuộc hẹn nhẹ nhàng; phối cùng giày bệt, cao gót thấp '
                        .'hoặc phụ kiện tối giản để hoàn thiện vẻ ngoài sang trọng không phô trương.',
                    'material' => $material,
                    'care_instructions' => 'Giặt nhẹ ở nhiệt độ thấp, không dùng chất tẩy mạnh, phơi trong bóng râm và ủi ở nhiệt độ vừa. Bảo quản nơi khô thoáng.',
                    'price' => $price,
                    'compare_at_price' => $compareAt,
                    'cost_price' => (int) round($price * 0.5),
                    'status' => $status,
                    'is_featured' => $featured,
                    'published_at' => $publishedAt,
                    'meta_title' => $name.' | VELNORA DAILY',
                    'meta_description' => $name.' — '.$material.', thiết kế tối giản thanh lịch tại VELNORA DAILY.',
                ]);

                // Danh mục chính + danh mục cha (nếu có), đúng 1 is_primary.
                $pivot = [$categories[$categorySlug] => ['is_primary' => true]];
                if (isset($parentOf[$categorySlug])) {
                    $pivot[$categories[$parentOf[$categorySlug]]] = ['is_primary' => false];
                }
                $product->categories()->syncWithoutDetaching($pivot);
                foreach ($pivot as $categoryId => $attrs) {
                    $product->categories()->updateExistingPivot($categoryId, $attrs);
                }

                foreach ($collectionSlugs as $sort => $collectionSlug) {
                    $product->collections()->syncWithoutDetaching([
                        $collections[$collectionSlug] => ['sort_order' => $sort + 1],
                    ]);
                }

                // 3–5 ảnh asset thật, đúng 1 ảnh chính, alt tiếng Việt.
                $imageCount = 3 + ($index % 3);
                $images = [$primaryImage];
                for ($k = 0; count($images) < $imageCount; $k++) {
                    $candidate = $imagePool[($index * 2 + $k) % count($imagePool)];
                    if (! in_array($candidate, $images, true)) {
                        $images[] = $candidate;
                    }
                }
                foreach ($images as $sort => $path) {
                    ProductImage::updateOrCreate(
                        ['product_id' => $product->id, 'image_path' => $path],
                        [
                            'product_variant_id' => null,
                            'alt_text' => $name.($sort === 0 ? ' — ảnh chính' : ' — góc chụp '.($sort + 1)),
                            'sort_order' => $sort + 1,
                            'is_primary' => $sort === 0,
                        ]
                    );
                }

                if ($compareAt) {
                    ProductPromotion::updateOrCreate(
                        ['product_id' => $product->id, 'product_variant_id' => null, 'name' => 'Ưu đãi '.$name],
                        [
                            'discount_type' => 'percentage',
                            'discount_value' => round((1 - $price / $compareAt) * 100, 2),
                            'promotional_price' => $price, 'status' => 'active',
                            'starts_at' => '2026-12-01 00:00:00', 'ends_at' => '2027-03-31 23:59:59',
                        ]
                    );
                }

                foreach ($colorSlugs as $colorSlug) {
                    foreach ($sizeCodes as $sizeCode) {
                        // Giá riêng theo size: XS rẻ hơn 10.000₫, XL đắt hơn 20.000₫.
                        $delta = match ($sizeCode) { 'XS' => -10000, 'XL' => 20000, default => 0 };
                        ProductVariant::updateOrCreate(
                            ['sku' => $productSku.'-'.$colorCode[$colorSlug].'-'.$sizeCode],
                            [
                                'product_id' => $product->id,
                                'color_id' => $colors[$colorSlug],
                                'size_id' => $sizes[$sizeCode],
                                'barcode' => null,
                                'price' => $price + $delta,
                                'compare_at_price' => $compareAt ? $compareAt + $delta : null,
                                'cost_price' => (int) round(($price + $delta) * 0.5),
                                'weight_grams' => $categorySlug === 'phu-kien' ? 150 : 400,
                                'status' => 'active',
                            ]
                        );
                    }
                }
            }
        });
    }
}
