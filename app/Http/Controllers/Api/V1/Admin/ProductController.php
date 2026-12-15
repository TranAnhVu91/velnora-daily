<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Admin\AdminProductIndexRequest;
use App\Http\Requests\Api\V1\Admin\BulkProductRequest;
use App\Models\ActivityLog;
use App\Http\Requests\Api\V1\Admin\StoreProductRequest;
use App\Http\Requests\Api\V1\Admin\UpdateProductRequest;
use App\Http\Requests\Api\V1\Admin\UpdateProductStatusRequest;
use App\Http\Resources\Api\V1\ProductResource;
use App\Models\Product;
use App\Services\Api\ProductService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(private ProductService $products) {}

    public function index(AdminProductIndexRequest $request): JsonResponse
    {
        Gate::authorize('viewAny', Product::class);
        $paginator = $this->products->adminList($request->filters());

        return ApiResponse::success(
            ProductResource::collection($paginator)->additional(['admin' => true]),
            'Lấy danh sách sản phẩm thành công.'
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);
        // Tạo variant lồng nhau cần thêm quyền manage_variants.
        if (! empty($request->validated()['variants'] ?? [])) {
            Gate::authorize('manageVariants', Product::class);
        }
        $product = $this->products->create($request->validated());

        return ApiResponse::success($this->resource($request, $product), 'Tạo sản phẩm thành công.', 201);
    }

    public function show(Request $request, int $product): JsonResponse
    {
        $model = $this->products->adminDetail($product);
        Gate::authorize('view', $model);

        return ApiResponse::success($this->resource($request, $model), 'Lấy chi tiết sản phẩm thành công.');
    }

    public function update(UpdateProductRequest $request, int $product): JsonResponse
    {
        $model = Product::withTrashed()->findOrFail($product);
        Gate::authorize('update', $model);
        $updated = $this->products->update($model, $request->validated());

        return ApiResponse::success($this->resource($request, $updated), 'Cập nhật sản phẩm thành công.');
    }

    /** Đổi trạng thái / nổi bật / thời điểm xuất bản. */
    public function updateStatus(UpdateProductStatusRequest $request, int $product): JsonResponse
    {
        $model = Product::withTrashed()->findOrFail($product);
        Gate::authorize('update', $model);
        $data = $request->validated();
        if (($data['status'] ?? null) === 'active' && empty($data['published_at']) && $model->published_at === null) {
            $data['published_at'] = now();
        }
        $model->fill($data)->save();

        return ApiResponse::success($this->resource($request, $this->products->adminDetail($model->id)), 'Cập nhật trạng thái sản phẩm thành công.');
    }

    /** Xóa mềm (soft delete). Không xóa cứng qua API. */
    public function destroy(int $product): JsonResponse
    {
        $model = Product::findOrFail($product);
        Gate::authorize('delete', $model);
        $model->delete();

        return ApiResponse::success(null, 'Đã xóa sản phẩm (xóa mềm).');
    }

    public function restore(Request $request, int $product): JsonResponse
    {
        $model = Product::onlyTrashed()->findOrFail($product);
        Gate::authorize('restore', $model);
        $model->restore();

        return ApiResponse::success($this->resource($request, $this->products->adminDetail($model->id)), 'Đã khôi phục sản phẩm.');
    }

    /**
     * Thao tác hàng loạt (Giai đoạn 3): xóa mềm / đổi trạng thái / gán danh mục.
     * Quyền theo action: delete cần products.delete, còn lại cần products.update.
     * Toàn bộ trong transaction + audit log; ID không tồn tại bị bỏ qua và báo số lượng.
     */
    public function bulk(BulkProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $action = $data['action'];
        abort_unless($request->user()->hasPermissionTo($action === 'delete' ? 'products.delete' : 'products.update'), 403, 'Bạn không có quyền thực hiện thao tác này.');

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $affected = DB::transaction(function () use ($data, $action, $ids, $request) {
            $products = Product::query()->whereIn('id', $ids)->lockForUpdate()->get();
            $count = 0;
            foreach ($products as $product) {
                if ($action === 'delete') {
                    $product->delete();
                } elseif ($action === 'status') {
                    $product->status = $data['status'];
                    if ($data['status'] === 'active' && $product->published_at === null) {
                        $product->published_at = now();
                    }
                    $product->save();
                } else {
                    // Gán thêm danh mục (không gỡ danh mục hiện có), giữ is_primary cũ.
                    $product->categories()->syncWithoutDetaching([
                        (int) $data['category_id'] => ['is_primary' => false],
                    ]);
                }
                $count++;
            }

            ActivityLog::create([
                'user_id' => $request->user()->id,
                'action' => 'products.bulk.'.$action,
                'subject_type' => Product::class,
                'subject_id' => null,
                'old_values' => null,
                'new_values' => [
                    'ids' => $products->pluck('id')->all(),
                    'status' => $data['status'] ?? null,
                    'category_id' => $data['category_id'] ?? null,
                    'affected' => $count,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ]);

            return $count;
        });

        return ApiResponse::success([
            'action' => $action,
            'affected' => $affected,
            'requested' => count($ids),
            'skipped' => count($ids) - $affected,
        ], 'Đã thực hiện thao tác hàng loạt trên '.$affected.' sản phẩm.');
    }

    /** Xuất CSV danh sách đã lọc (tối đa 5000 dòng), cần products.view. */
    public function export(AdminProductIndexRequest $request): StreamedResponse
    {
        Gate::authorize('viewAny', Product::class);
        $filters = $request->filters();
        $filters['per_page'] = 5000;
        $filters['page'] = 1;
        $rows = $this->products->adminList($filters)->items();

        $escape = function ($value): string {
            $value = (string) ($value ?? '');
            // Chống CSV formula injection khi mở bằng Excel/Sheets.
            if ($value !== '' && str_contains('=+-@', $value[0])) {
                $value = "'".$value;
            }

            return $value;
        };

        return response()->streamDownload(function () use ($rows, $escape) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM để Excel đọc đúng tiếng Việt.
            fputcsv($out, ['ID', 'Tên sản phẩm', 'Slug', 'SKU', 'Danh mục', 'Thương hiệu', 'Giá bán', 'Giá gốc', 'Số biến thể', 'Tồn khả dụng', 'Trạng thái', 'Nổi bật', 'Ngày tạo']);
            foreach ($rows as $p) {
                fputcsv($out, array_map($escape, [
                    $p->id, $p->name, $p->slug, $p->sku ?: $p->representative_sku,
                    $p->categories->pluck('name')->implode('; '), $p->brand?->name,
                    $p->price, $p->compare_at_price, $p->variants_count, (int) $p->stock_available,
                    $p->status, $p->is_featured ? 'Có' : 'Không', $p->created_at?->format('Y-m-d H:i:s'),
                ]));
            }
            fclose($out);
        }, 'velnora-products-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function resource(Request $request, Product $product): array
    {
        return (new ProductResource($product))->additional(['admin' => true, 'detail' => true])->resolve($request);
    }
}
