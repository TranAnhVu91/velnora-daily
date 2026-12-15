<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\AttachCollectionProductsRequest;
use App\Http\Requests\Api\V1\Admin\StoreCollectionRequest;
use App\Http\Requests\Api\V1\Admin\UpdateCollectionRequest;
use App\Http\Resources\Api\V1\CollectionResource;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Collection;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class CollectionController extends TaxonomyController
{
    protected function modelClass(): string
    {
        return Collection::class;
    }

    protected function resourceClass(): string
    {
        return CollectionResource::class;
    }

    protected function label(): string
    {
        return 'bộ sưu tập';
    }

    protected function storeRequestClass(): string
    {
        return StoreCollectionRequest::class;
    }

    protected function updateRequestClass(): string
    {
        return UpdateCollectionRequest::class;
    }

    /** Danh sách sản phẩm trong bộ sưu tập (admin, gồm draft). */
    public function products(Request $request, int $collection): JsonResponse
    {
        $model = Collection::withTrashed()->findOrFail($collection);
        Gate::authorize('view', $model);
        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100'], 'page' => ['nullable', 'integer', 'min:1']]);
        $paginator = $model->products()->with(['brand:id,name,slug', 'images'])
            ->paginate($request->integer('per_page', 20));

        return ApiResponse::success(
            ProductResource::collection($paginator)->additional(['admin' => true]),
            'Lấy sản phẩm trong bộ sưu tập thành công.'
        );
    }

    /** Gắn sản phẩm vào bộ sưu tập (không trùng, giữ thứ tự gửi lên). */
    public function attachProducts(AttachCollectionProductsRequest $request, int $collection): JsonResponse
    {
        $model = Collection::findOrFail($collection);
        Gate::authorize('update', $model);
        DB::transaction(function () use ($model, $request) {
            $next = (int) $model->products()->max('collection_products.sort_order');
            $pivot = [];
            foreach ($request->validated()['product_ids'] as $id) {
                if (! $model->products()->where('products.id', $id)->exists()) {
                    $pivot[$id] = ['sort_order' => ++$next];
                }
            }
            if ($pivot !== []) {
                $model->products()->attach($pivot);
            }
        });

        $this->catalog->audit($request, 'collections.products_attached', $model, null,
            ['product_ids' => $request->validated()['product_ids']]);

        return ApiResponse::success(
            ['collection_id' => $model->id, 'products_count' => $model->products()->count()],
            'Đã gắn sản phẩm vào bộ sưu tập.'
        );
    }

    /** Gỡ sản phẩm khỏi bộ sưu tập. */
    public function detachProducts(AttachCollectionProductsRequest $request, int $collection): JsonResponse
    {
        $model = Collection::findOrFail($collection);
        Gate::authorize('update', $model);
        $model->products()->detach($request->validated()['product_ids']);
        $this->catalog->audit($request, 'collections.products_detached', $model,
            ['product_ids' => $request->validated()['product_ids']], null);

        return ApiResponse::success(
            ['collection_id' => $model->id, 'products_count' => $model->products()->count()],
            'Đã gỡ sản phẩm khỏi bộ sưu tập.'
        );
    }
}
