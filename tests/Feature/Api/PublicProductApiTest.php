<?php

namespace Tests\Feature\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\Warehouse;

class PublicProductApiTest extends ApiTestCase
{
    private function publishedProduct(array $attrs = []): Product
    {
        return Product::factory()->create(array_merge([
            'status' => 'active', 'published_at' => now()->subDay(),
        ], $attrs));
    }

    public function test_guest_sees_only_published_products(): void
    {
        $this->publishedProduct(['name' => 'Áo Công Khai']);
        Product::factory()->draft()->create(['name' => 'Áo Nháp']);
        $this->publishedProduct(['name' => 'Áo Tương Lai', 'published_at' => now()->addDays(2)]);
        $deleted = $this->publishedProduct(['name' => 'Áo Đã Xóa']);
        $deleted->delete();
        $inactive = $this->publishedProduct(['name' => 'Áo Ngừng Bán', 'status' => 'inactive']);

        $response = $this->getJson('/api/v1/products');
        $response->assertOk()->assertJsonPath('success', true)
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.name', 'Áo Công Khai');
        // Không lộ trường nhạy cảm ở public.
        $this->assertArrayNotHasKey('cost_price', $response->json('data.0'));
        $this->assertArrayNotHasKey('status', $response->json('data.0'));
        $this->assertArrayNotHasKey('deleted_at', $response->json('data.0'));
    }

    public function test_guest_cannot_view_draft_detail(): void
    {
        $draft = Product::factory()->draft()->create();
        $this->getJson('/api/v1/products/'.$draft->slug)->assertNotFound()
            ->assertJsonPath('success', false);
        $this->getJson('/api/v1/products/khong-ton-tai')->assertNotFound();
    }

    public function test_keyword_search_vietnamese_with_and_without_diacritics_and_sku(): void
    {
        $p = $this->publishedProduct(['name' => 'Đầm Lụa Hai Dây Ivory', 'slug' => 'dam-lua-hai-day-ivory', 'sku' => 'VDN-P03']);
        ProductVariant::factory()->create(['product_id' => $p->id, 'sku' => 'VDN-P03-IVORY-M']);
        $this->publishedProduct(['name' => 'Quần Ống Rộng', 'slug' => 'quan-ong-rong-test', 'sku' => 'VDN-Q01']);

        foreach (['Đầm Lụa', 'dam lua', 'đầm', 'VDN-P03', 'VDN-P03-IVORY'] as $keyword) {
            $this->getJson('/api/v1/products?keyword='.urlencode($keyword))
                ->assertOk()->assertJsonPath('meta.total', 1)
                ->assertJsonPath('data.0.slug', 'dam-lua-hai-day-ivory');
        }
    }

    public function test_combined_filters_category_brand_price_color_size_stock_featured_collection(): void
    {
        $brand = Brand::factory()->create();
        $otherBrand = Brand::factory()->create();
        $category = Category::factory()->create();
        $collection = Collection::factory()->create();
        $color = Color::factory()->create(['slug' => 'beige-test']);
        $size = Size::factory()->create(['code' => 'M-TEST']);
        $warehouse = Warehouse::factory()->create();

        $match = $this->publishedProduct(['brand_id' => $brand->id, 'price' => 800000, 'is_featured' => true]);
        $match->categories()->attach($category->id, ['is_primary' => true]);
        $match->collections()->attach($collection->id, ['sort_order' => 1]);
        $variant = ProductVariant::factory()->create([
            'product_id' => $match->id, 'color_id' => $color->id, 'size_id' => $size->id, 'status' => 'active',
        ]);
        Inventory::factory()->create(['product_variant_id' => $variant->id, 'warehouse_id' => $warehouse->id,
            'quantity_on_hand' => 5, 'quantity_reserved' => 1]);

        // Sản phẩm nhiễu: khác brand, giá cao, không featured, hết hàng.
        $noise = $this->publishedProduct(['brand_id' => $otherBrand->id, 'price' => 2000000, 'is_featured' => false]);
        $noise->categories()->attach($category->id);
        $noiseVariant = ProductVariant::factory()->create([
            'product_id' => $noise->id, 'color_id' => $color->id, 'size_id' => $size->id,
        ]);
        Inventory::factory()->outOfStock()->create(['product_variant_id' => $noiseVariant->id, 'warehouse_id' => $warehouse->id]);

        $query = http_build_query([
            'category' => $category->slug, 'brand_id' => $brand->id,
            'min_price' => 500000, 'max_price' => 1000000,
            'color' => 'beige-test', 'size' => 'M-TEST',
            'is_featured' => 1, 'in_stock' => 1, 'collection' => $collection->slug,
        ]);
        $this->getJson('/api/v1/products?'.$query)->assertOk()
            ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $match->id)
            ->assertJsonPath('data.0.in_stock', true);

        // in_stock=0 trả sản phẩm hết hàng (theo biến thể active).
        $this->getJson('/api/v1/products?in_stock=0')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $noise->id);
        // color_id/size_id cũng hoạt động.
        $this->getJson("/api/v1/products?color_id={$color->id}&size_id={$size->id}")
            ->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_sort_whitelist_and_pagination_limits(): void
    {
        $this->publishedProduct(['name' => 'B Sản Phẩm', 'price' => 300000, 'published_at' => now()->subDays(3)]);
        $this->publishedProduct(['name' => 'A Sản Phẩm', 'price' => 100000, 'published_at' => now()->subDays(1)]);
        $this->publishedProduct(['name' => 'C Sản Phẩm', 'price' => 200000, 'published_at' => now()->subDays(2)]);

        $this->getJson('/api/v1/products?sort=price_asc')->assertJsonPath('data.0.price', '100000.00');
        $this->getJson('/api/v1/products?sort=price_desc')->assertJsonPath('data.0.price', '300000.00');
        $this->getJson('/api/v1/products?sort=name_asc')->assertJsonPath('data.0.name', 'A Sản Phẩm');
        $this->getJson('/api/v1/products?sort=name_desc')->assertJsonPath('data.0.name', 'C Sản Phẩm');
        $this->getJson('/api/v1/products?sort=newest')->assertJsonPath('data.0.name', 'A Sản Phẩm');
        $this->getJson('/api/v1/products?sort=oldest')->assertJsonPath('data.0.name', 'B Sản Phẩm');
        // Sort ngoài whitelist / per_page quá giới hạn / min>max => 422.
        $this->getJson('/api/v1/products?sort=price;DROP')->assertUnprocessable();
        $this->getJson('/api/v1/products?per_page=101')->assertUnprocessable();
        $this->getJson('/api/v1/products?per_page=0')->assertUnprocessable();
        $this->getJson('/api/v1/products?min_price=200&max_price=100')->assertUnprocessable();
        $this->getJson('/api/v1/products?min_price=-5')->assertUnprocessable();

        $page = $this->getJson('/api/v1/products?per_page=2&page=2')->assertOk();
        $page->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2)
            ->assertJsonPath('meta.current_page', 2);
        $this->assertCount(1, $page->json('data'));
    }

    public function test_product_detail_variants_reviews_related_collections(): void
    {
        $category = Category::factory()->create();
        $collection = Collection::factory()->create();
        $color = Color::factory()->create();
        $size = Size::factory()->create();
        $warehouse = Warehouse::factory()->create();
        $product = $this->publishedProduct(['price' => 900000]);
        $product->categories()->attach($category->id, ['is_primary' => true]);
        $product->collections()->attach($collection->id, ['sort_order' => 1]);
        ProductImage::factory()->primary()->create(['product_id' => $product->id]);
        $active = ProductVariant::factory()->create(['product_id' => $product->id,
            'color_id' => $color->id, 'size_id' => $size->id, 'price' => 950000, 'status' => 'active']);
        Inventory::factory()->create(['product_variant_id' => $active->id, 'warehouse_id' => $warehouse->id,
            'quantity_on_hand' => 7, 'quantity_reserved' => 2]);
        ProductVariant::factory()->inactive()->create(['product_id' => $product->id]);
        ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'approved', 'rating' => 5]);
        ProductReview::factory()->create(['product_id' => $product->id, 'status' => 'pending', 'rating' => 1]);
        $related = $this->publishedProduct(['name' => 'Sản Phẩm Liên Quan']);
        $related->categories()->attach($category->id);

        $response = $this->getJson('/api/v1/products/'.$product->slug)->assertOk();
        $response->assertJsonPath('data.brand.id', $product->brand_id)
            ->assertJsonPath('data.categories.0.id', $category->id)
            ->assertJsonPath('data.collections.0.id', $collection->id)
            ->assertJsonPath('data.images.0.is_primary', true)
            ->assertJsonPath('data.colors.0.id', $color->id)
            ->assertJsonPath('data.sizes.0.id', $size->id)
            ->assertJsonCount(1, 'data.variants') // biến thể inactive bị ẩn
            ->assertJsonPath('data.variants.0.sku', $active->sku)
            ->assertJsonPath('data.variants.0.price', '950000.00')
            ->assertJsonPath('data.variants.0.in_stock', true)
            ->assertJsonCount(1, 'data.reviews') // chỉ review đã duyệt
            ->assertJsonPath('data.reviews_count', 1)
            ->assertJsonPath('data.related_products.0.id', $related->id);
        // Không lộ tồn chi tiết/cost ở public.
        $this->assertArrayHasKey('quantity_available', $response->json('data.variants.0'));
        $this->assertArrayNotHasKey('inventory', $response->json('data.variants.0'));
        $this->assertArrayNotHasKey('cost_price', $response->json('data.variants.0'));
        $this->assertArrayNotHasKey('inventory', $response->json('data.variants.0'));
    }

    public function test_public_catalog_endpoints(): void
    {
        $parent = Category::factory()->create();
        $child = Category::factory()->create(['parent_id' => $parent->id]);
        Category::factory()->inactive()->create();
        $brand = Brand::factory()->create();
        Brand::factory()->inactive()->create();
        $collection = Collection::factory()->create();
        Collection::factory()->draft()->create();
        Color::factory()->create();
        Color::factory()->inactive()->create();
        Size::factory()->create();
        Size::factory()->inactive()->create();
        $product = $this->publishedProduct(['brand_id' => $brand->id]);
        $product->categories()->attach($child->id);
        $product->collections()->attach($collection->id, ['sort_order' => 1]);

        $this->getJson('/api/v1/categories')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/categories?tree=1')->assertOk()
            ->assertJsonPath('data.0.id', $parent->id)
            ->assertJsonPath('data.0.children.0.id', $child->id);
        $this->getJson('/api/v1/categories/'.$child->slug)->assertOk()
            ->assertJsonPath('data.parent.id', $parent->id)
            ->assertJsonPath('data.products_count', 1);
        $this->getJson('/api/v1/categories/'.$child->slug.'/products')->assertOk()
            ->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/brands')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/brands/'.$brand->slug.'/products')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/collections')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/collections/'.$collection->slug)->assertOk();
        $this->getJson('/api/v1/collections/'.$collection->slug.'/products')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/v1/colors')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/sizes')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/categories/khong-co')->assertNotFound();
    }

    public function test_sql_injection_keyword_is_safe(): void
    {
        $this->publishedProduct();
        $this->getJson('/api/v1/products?keyword='.urlencode("' OR 1=1 --"))
            ->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/products?keyword='.urlencode('%_'))->assertOk()->assertJsonPath('meta.total', 0);
    }
}
