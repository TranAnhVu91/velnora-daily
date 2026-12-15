<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Services\Api\CatalogService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** CRUD dùng chung cho Category/Brand/Collection (policy riêng từng model). */
abstract class TaxonomyController extends Controller
{
    abstract protected function modelClass(): string;

    abstract protected function resourceClass(): string;

    abstract protected function label(): string;

    abstract protected function storeRequestClass(): string;

    abstract protected function updateRequestClass(): string;

    public function __construct(protected CatalogService $catalog) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', $this->modelClass());
        $request->validate([
            'keyword' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', 'string', 'max:32'],
            'parent_id' => ['nullable', 'integer', 'min:1'],
            'trashed' => ['nullable', Rule::in(['with', 'only'])],
            'sort' => ['nullable', Rule::in(['sort_order', 'name', '-name', 'newest', 'oldest', 'products'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $class = $this->modelClass();
        $query = $class::query()->withCount('products');
        if ($class === Category::class) {
            $query->withCount('children');
        }
        match ($request->input('sort', 'sort_order')) {
            'name' => $query->orderBy('name'),
            '-name' => $query->orderByDesc('name'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            'products' => $query->orderByDesc('products_count')->orderBy('name'),
            default => $query->orderBy('sort_order')->orderBy('name'),
        };
        match ($request->input('trashed')) {
            'only' => $query->onlyTrashed(),
            'with' => $query->withTrashed(),
            default => null,
        };
        $query->when($request->filled('status'), fn ($q) => $q->where('status', $request->input('status')))
            ->when($request->filled('keyword'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.addcslashes($request->input('keyword'), '%_\\').'%')
                ->orWhere('slug', 'like', '%'.addcslashes($request->input('keyword'), '%_\\').'%')));
        if ($request->filled('parent_id') && $class === Category::class) {
            $query->where('parent_id', $request->integer('parent_id'));
        }
        if ($class === Category::class) {
            $query->with(['parent', 'children' => fn ($q) => $q->orderBy('sort_order')]);
        }
        $paginator = $query->paginate($request->integer('per_page', 50));
        $resource = $this->resourceClass();

        return ApiResponse::success(
            $resource::collection($paginator)->additional(['admin' => true]),
            'Lấy danh sách '.$this->label().' thành công.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', $this->modelClass());
        $form = app($this->storeRequestClass());
        $data = $form->validated();
        $this->beforeSave($data, null);
        $data = $this->catalog->prepareSlug($this->modelClass(), $data);
        $class = $this->modelClass();
        $model = $class::create($data);
        $this->catalog->audit($request, $this->auditPrefix().'.created', $model, null, $model->only(array_keys($data)));

        return ApiResponse::success($this->resource($model->fresh()), 'Tạo '.$this->label().' thành công.', 201);
    }

    public function show(int $id): JsonResponse
    {
        $model = $this->find($id);
        Gate::authorize('view', $model);

        return ApiResponse::success($this->resource($model), 'Lấy chi tiết '.$this->label().' thành công.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $model = $this->find($id);
        Gate::authorize('update', $model);
        $form = app($this->updateRequestClass());
        $data = $form->validated();
        $this->beforeSave($data, $model);
        $data = $this->catalog->prepareSlug($this->modelClass(), $data, $model);
        $old = $model->only(array_keys($data));
        $model->fill($data)->save();
        $this->catalog->audit($request, $this->auditPrefix().'.updated', $model, $old, $model->only(array_keys($data)));

        return ApiResponse::success($this->resource($model->fresh()), 'Cập nhật '.$this->label().' thành công.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $class = $this->modelClass();
        $model = $class::findOrFail($id);
        Gate::authorize('delete', $model);
        // Chặn xóa khi còn quan hệ đang dùng để không mất tính toàn vẹn.
        if ($class === Category::class) {
            $children = $model->children()->count();
            $products = $model->products()->count();
            if ($children > 0 || $products > 0) {
                throw ValidationException::withMessages(['id' => [
                    'Không thể xóa danh mục đang có '.$children.' danh mục con và '.$products.' sản phẩm liên kết. Hãy chuyển sản phẩm/danh mục con hoặc tắt trạng thái thay vì xóa.',
                ]]);
            }
        }
        if ($class === Brand::class && ($products = $model->products()->count()) > 0) {
            throw ValidationException::withMessages(['id' => [
                'Không thể xóa thương hiệu đang có '.$products.' sản phẩm liên kết. Hãy chuyển sản phẩm sang thương hiệu khác hoặc tắt trạng thái thay vì xóa.',
            ]]);
        }
        $this->catalog->audit($request, $this->auditPrefix().'.deleted', $model, $model->only(['id', 'name', 'slug']), null);
        $model->delete();

        return ApiResponse::success(null, 'Đã xóa '.$this->label().' (xóa mềm).');
    }

    public function restore(Request $request, int $id): JsonResponse
    {
        $class = $this->modelClass();
        $model = $class::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $model);
        $model->restore();
        $this->catalog->audit($request, $this->auditPrefix().'.restored', $model, null, $model->only(['id', 'name', 'slug']));

        return ApiResponse::success($this->resource($model->fresh()), 'Đã khôi phục '.$this->label().'.');
    }

    protected function auditPrefix(): string
    {
        return match ($this->modelClass()) {
            Category::class => 'categories',
            Brand::class => 'brands',
            default => 'collections',
        };
    }

    protected function beforeSave(array $data, ?Model $existing): void {}

    protected function find(int $id): Model
    {
        $class = $this->modelClass();
        $query = $class::withTrashed()->withCount('products');
        if ($class === Category::class) {
            $query->with(['parent', 'children' => fn ($q) => $q->orderBy('sort_order')]);
        }

        return $query->findOrFail($id);
    }

    protected function resource(Model $model): array
    {
        $resource = $this->resourceClass();

        return (new $resource($model))->additional(['admin' => true])->resolve();
    }
}
