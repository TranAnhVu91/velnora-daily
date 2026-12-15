<?php

namespace App\Services\Api;

use App\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Logic truy vấn/ghi sản phẩm cho API. Không Repository thừa:
 * Eloquent query nằm tại đây, controller chỉ điều phối request/response.
 */
class ProductService
{
    public const SORTS = ['price_asc', 'price_desc', 'newest', 'oldest', 'name_asc', 'name_desc'];

    /** Danh sách công khai: chỉ published (active + published_at đã tới), không draft/deleted. */
    public function publicList(array $filters): LengthAwarePaginator
    {
        $query = Product::query()->published()
            ->with([
                'brand:id,name,slug,status',
                'categories' => fn ($q) => $q->where('categories.status', 'active')
                    ->select('categories.id', 'categories.name', 'categories.slug', 'categories.parent_id', 'categories.status'),
                'collections' => fn ($q) => $q->where('collections.status', 'active')
                    ->select('collections.id', 'collections.name', 'collections.slug', 'collections.description', 'collections.image_path', 'collections.status', 'collections.sort_order'),
                'images',
                'variants' => fn ($q) => $q->where('status', 'active')->with(['color', 'size', 'product:id,price', 'inventory:id,product_variant_id,quantity_available']),
            ])
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->where('status', 'approved')])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->where('status', 'approved')], 'rating');

        $this->applyFilters($query, $filters, public: true);
        $this->applySort($query, $filters['sort'] ?? 'newest');

        return $query->paginate($filters['per_page'] ?? 20, ['*'], 'page', $filters['page'] ?? 1);
    }

    /** Chi tiết công khai theo slug + reviews đã duyệt + related (cùng category/brand). */
    public function publicDetail(string $slug): Product
    {
        $product = Product::query()->published()->where('slug', $slug)
            ->with([
                'brand:id,name,slug,description,logo_path,status',
                'categories' => fn ($q) => $q->where('categories.status', 'active'),
                'collections' => fn ($q) => $q->where('collections.status', 'active'),
                'images',
                'variants' => fn ($q) => $q->where('status', 'active')
                    ->with(['color', 'size', 'product:id,price', 'inventory:id,product_variant_id,quantity_available'])
                    ->orderBy('id'),
                'reviews' => fn ($q) => $q->where('status', 'approved')
                    ->with('user:id,name')->latest()->limit(50),
            ])
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->where('status', 'approved')])
            ->withAvg(['reviews as rating_avg' => fn ($q) => $q->where('status', 'approved')], 'rating')
            ->firstOrFail();

        $categoryIds = $product->categories->pluck('id');
        $related = Product::query()->published()->whereKeyNot($product->id)
            ->where(function (Builder $q) use ($categoryIds, $product) {
                $q->when($categoryIds->isNotEmpty(), fn ($w) => $w->whereHas('categories', fn ($c) => $c->whereIn('categories.id', $categoryIds)))
                    ->when($product->brand_id, fn ($w) => $w->orWhere('brand_id', $product->brand_id));
            })
            ->with(['brand:id,name,slug,status', 'images', 'variants' => fn ($q) => $q->where('status', 'active')->with(['color', 'size', 'product:id,price', 'inventory:id,product_variant_id,quantity_available'])])
            ->latest('published_at')->limit(8)->get();
        $product->setRelation('related', $related);

        return $product;
    }

    /** Danh sách admin: thấy draft/inactive/archived; deleted theo tham số trashed (đã qua Policy). */
    public function adminList(array $filters): LengthAwarePaginator
    {
        $query = Product::query()
            ->with(['brand:id,name,slug,status', 'categories:id,name,slug,parent_id,status', 'images'])
            ->withCount(['variants', 'images', 'reviews'])
            // Tổng tồn khả dụng + SKU biến thể đầu tiên cho bảng quản trị (Giai đoạn 3),
            // aggregate bằng subquery để không N+1 và không tải toàn bộ biến thể.
            ->addSelect([
                'stock_available' => DB::table('inventory')
                    ->join('product_variants', 'product_variants.id', '=', 'inventory.product_variant_id')
                    ->whereColumn('product_variants.product_id', 'products.id')
                    ->whereNull('product_variants.deleted_at')
                    ->selectRaw('COALESCE(SUM(inventory.quantity_available), 0)'),
                'representative_sku' => DB::table('product_variants')
                    ->whereColumn('product_variants.product_id', 'products.id')
                    ->whereNull('product_variants.deleted_at')
                    ->orderBy('product_variants.id')
                    ->select('product_variants.sku')
                    ->limit(1),
            ]);

        match ($filters['trashed'] ?? null) {
            'only' => $query->onlyTrashed(),
            'with' => $query->withTrashed(),
            default => null,
        };
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        $this->applyFilters($query, $filters, public: false);
        $this->applySort($query, $filters['sort'] ?? 'newest');

        return $query->paginate($filters['per_page'] ?? 20, ['*'], 'page', $filters['page'] ?? 1);
    }

    public function adminDetail(int $id): Product
    {
        return Product::withTrashed()->whereKey($id)
            ->with([
                'brand', 'categories', 'collections', 'images',
                'variants' => fn ($q) => $q->withTrashed()->with(['color', 'size', 'inventory']),
            ])
            ->withCount(['variants', 'images', 'reviews'])
            ->firstOrFail();
    }

    /**
     * Tạo sản phẩm + category/collection/variant lồng nhau trong 1 transaction.
     * Lỗi bất kỳ (SKU trùng, tổ hợp trùng...) => rollback toàn bộ.
     */
    public function create(array $data): Product
    {
        return DB::transaction(function () use ($data) {
            $categoryIds = $data['category_ids'] ?? [];
            $collectionIds = $data['collection_ids'] ?? [];
            $variants = $data['variants'] ?? [];
            $primaryCategoryId = $data['primary_category_id'] ?? ($categoryIds[0] ?? null);
            unset($data['category_ids'], $data['collection_ids'], $data['variants'], $data['primary_category_id']);

            $data['slug'] = $this->uniqueSlug($data['slug'] ?? Str::slug($data['name']));
            $product = Product::create($data);
            $this->syncCategories($product, $categoryIds, $primaryCategoryId);
            if ($collectionIds !== []) {
                $product->collections()->sync($this->collectionPivot($collectionIds));
            }
            foreach ($variants as $variant) {
                app(ProductVariantService::class)->create($product, $variant);
            }

            return $this->adminDetail($product->id);
        });
    }

    public function update(Product $product, array $data): Product
    {
        return DB::transaction(function () use ($product, $data) {
            $hasCategories = array_key_exists('category_ids', $data);
            $hasCollections = array_key_exists('collection_ids', $data);
            $categoryIds = $data['category_ids'] ?? [];
            $collectionIds = $data['collection_ids'] ?? [];
            $primaryCategoryId = $data['primary_category_id'] ?? ($categoryIds[0] ?? null);
            unset($data['category_ids'], $data['collection_ids'], $data['primary_category_id'], $data['variants']);

            if (array_key_exists('slug', $data) && empty($data['slug']) && ! empty($data['name'])) {
                $data['slug'] = $this->uniqueSlug(Str::slug($data['name']), $product->id);
            }
            $product->fill($data)->save();
            if ($hasCategories) {
                $this->syncCategories($product, $categoryIds, $primaryCategoryId);
            }
            if ($hasCollections) {
                $product->collections()->sync($this->collectionPivot($collectionIds));
            }

            return $this->adminDetail($product->id);
        });
    }

    public function uniqueSlug(string $base, ?int $ignoreId = null): string
    {
        $base = Str::slug($base) ?: 'san-pham';
        $slug = $base;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function syncCategories(Product $product, array $categoryIds, ?int $primaryCategoryId): void
    {
        $pivot = [];
        foreach (array_values(array_unique($categoryIds)) as $id) {
            $pivot[$id] = ['is_primary' => $primaryCategoryId !== null && (int) $id === (int) $primaryCategoryId];
        }
        $product->categories()->sync($pivot);
    }

    private function collectionPivot(array $collectionIds): array
    {
        $pivot = [];
        foreach (array_values(array_unique($collectionIds)) as $index => $id) {
            $pivot[$id] = ['sort_order' => $index + 1];
        }

        return $pivot;
    }

    private function applyFilters(Builder $query, array $f, bool $public): void
    {
        if (! empty($f['keyword'])) {
            $keyword = trim((string) $f['keyword']);
            // Collation utf8mb4_unicode_ci: LIKE không phân biệt dấu phần lớn tiếng Việt,
            // nhưng 'đ' != 'd'. Bổ sung tìm theo slug (ASCII) để "dam lua" khớp "Đầm Lụa".
            $slugKeyword = Str::slug($keyword);
            $like = '%'.$this->escapeLike($keyword).'%';
            $slugLike = '%'.$this->escapeLike($slugKeyword).'%';
            $query->where(function (Builder $q) use ($like, $slugLike, $slugKeyword) {
                $q->where('products.name', 'like', $like)
                    ->when($slugKeyword !== '', fn ($w) => $w->orWhere('products.slug', 'like', $slugLike))
                    ->orWhere('products.sku', 'like', $like)
                    ->orWhereHas('variants', fn ($v) => $v->where('product_variants.sku', 'like', $like)
                        ->orWhere('product_variants.barcode', 'like', $like));
            });
        }
        if (! empty($f['category_id'])) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $f['category_id'])
                ->when($public, fn ($w) => $w->where('categories.status', 'active')));
        } elseif (! empty($f['category'])) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.slug', $f['category'])
                ->when($public, fn ($w) => $w->where('categories.status', 'active')));
        }
        if (! empty($f['brand_id'])) {
            $query->where('brand_id', $f['brand_id']);
        } elseif (! empty($f['brand'])) {
            $query->whereHas('brand', fn ($q) => $q->where('slug', $f['brand'])
                ->when($public, fn ($w) => $w->where('status', 'active')));
        }
        if (! empty($f['collection_id'])) {
            $query->whereHas('collections', fn ($q) => $q->where('collections.id', $f['collection_id'])
                ->when($public, fn ($w) => $w->where('collections.status', 'active')));
        } elseif (! empty($f['collection'])) {
            $query->whereHas('collections', fn ($q) => $q->where('collections.slug', $f['collection'])
                ->when($public, fn ($w) => $w->where('collections.status', 'active')));
        }
        if (isset($f['min_price']) && $f['min_price'] !== null && $f['min_price'] !== '') {
            $query->where('products.price', '>=', $f['min_price']);
        }
        if (isset($f['max_price']) && $f['max_price'] !== null && $f['max_price'] !== '') {
            $query->where('products.price', '<=', $f['max_price']);
        }
        $variantFilter = function (Builder $q) use ($f, $public) {
            if ($public) {
                $q->where('product_variants.status', 'active');
            }
            if (! empty($f['color_id'])) {
                $q->where('product_variants.color_id', $f['color_id']);
            } elseif (! empty($f['color'])) {
                $q->whereHas('color', fn ($c) => $c->where('slug', $f['color'])->orWhere('name', $f['color']));
            }
            if (! empty($f['size_id'])) {
                $q->where('product_variants.size_id', $f['size_id']);
            } elseif (! empty($f['size'])) {
                $q->whereHas('size', fn ($s) => $s->where('code', $f['size'])->orWhere('name', $f['size']));
            }
            if (array_key_exists('in_stock', $f) && $f['in_stock'] !== null) {
                if (filter_var($f['in_stock'], FILTER_VALIDATE_BOOLEAN)) {
                    $q->whereHas('inventory', fn ($i) => $i->where('quantity_available', '>', 0));
                } else {
                    $q->whereDoesntHave('inventory', fn ($i) => $i->where('quantity_available', '>', 0));
                }
            }
        };
        if (! empty($f['color']) || ! empty($f['color_id']) || ! empty($f['size']) || ! empty($f['size_id'])
            || (array_key_exists('in_stock', $f) && $f['in_stock'] !== null)) {
            // color+size+in_stock phải khớp trên CÙNG một biến thể.
            if (array_key_exists('in_stock', $f) && $f['in_stock'] !== null
                && ! filter_var($f['in_stock'], FILTER_VALIDATE_BOOLEAN)
                && empty($f['color']) && empty($f['color_id']) && empty($f['size']) && empty($f['size_id'])) {
                $query->whereDoesntHave('variants', function ($q) use ($public) {
                    if ($public) {
                        $q->where('product_variants.status', 'active');
                    }
                    $q->whereHas('inventory', fn ($i) => $i->where('quantity_available', '>', 0));
                });
            } else {
                $query->whereHas('variants', $variantFilter);
            }
        }
        if (array_key_exists('is_featured', $f) && $f['is_featured'] !== null) {
            $query->where('is_featured', filter_var($f['is_featured'], FILTER_VALIDATE_BOOLEAN));
        }
    }

    private function applySort(Builder $query, string $sort): void
    {
        // Whitelist cứng — không bao giờ đưa input thẳng vào orderBy.
        match ($sort) {
            'price_asc' => $query->orderBy('products.price')->orderBy('products.id'),
            'price_desc' => $query->orderByDesc('products.price')->orderByDesc('products.id'),
            'oldest' => $query->orderBy('products.created_at')->orderBy('products.id'),
            'name_asc' => $query->orderBy('products.name')->orderBy('products.id'),
            'name_desc' => $query->orderByDesc('products.name')->orderByDesc('products.id'),
            default => $query->orderByDesc('products.published_at')->orderByDesc('products.created_at')->orderByDesc('products.id'),
        };
    }

    private function escapeLike(string $value): string
    {
        return addcslashes($value, '%_\\');
    }

    /** Ném lỗi validation nếu dữ liệu lồng nhau không hợp lệ (dùng trong transaction). */
    public static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
