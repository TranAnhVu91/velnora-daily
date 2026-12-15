<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Color;
use App\Services\Api\CatalogService;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** CRUD dùng chung cho Color/Size (không soft delete; chặn xóa khi biến thể đang dùng). */
abstract class VariantAttributeController extends Controller
{
    abstract protected function modelClass(): string;

    abstract protected function resourceClass(): string;

    abstract protected function label(): string;

    abstract protected function auditPrefix(): string;

    abstract protected function storeRequestClass(): string;

    abstract protected function updateRequestClass(): string;

    public function __construct(protected CatalogService $catalog) {}

    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', $this->modelClass());
        $request->validate([
            'keyword' => ['nullable', 'string', 'max:200'],
            'is_active' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['sort_order', 'name', '-name', 'newest', 'oldest'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $class = $this->modelClass();
        $query = $class::query()->withCount('variants');
        $query->when($request->filled('keyword'), function ($q) use ($request, $class) {
            $kw = '%'.addcslashes($request->input('keyword'), '%_\\').'%';
            $q->where(fn ($w) => $w->where('name', 'like', $kw)
                ->when($class === Color::class, fn ($x) => $x->orWhere('slug', 'like', $kw)->orWhere('hex_code', 'like', $kw))
                ->when($class !== Color::class, fn ($x) => $x->orWhere('code', 'like', $kw)));
        })->when($request->has('is_active') && $request->input('is_active') !== '',
            fn ($q) => $q->where('is_active', $request->boolean('is_active')));
        match ($request->input('sort', 'sort_order')) {
            'name' => $query->orderBy('name'),
            '-name' => $query->orderByDesc('name'),
            'newest' => $query->orderByDesc('created_at')->orderByDesc('id'),
            'oldest' => $query->orderBy('created_at')->orderBy('id'),
            default => $query->orderBy('sort_order')->orderBy('name'),
        };
        $resource = $this->resourceClass();

        return ApiResponse::success(
            $resource::collection($query->paginate($request->integer('per_page', 50))),
            'Lấy danh sách '.$this->label().' thành công.'
        );
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', $this->modelClass());
        $data = app($this->storeRequestClass())->validated();
        if ($this->modelClass() === Color::class) {
            $data = $this->catalog->prepareSlug(Color::class, $data);
        }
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
        $data = app($this->updateRequestClass())->validated();
        if ($this->modelClass() === Color::class) {
            $data = $this->catalog->prepareSlug(Color::class, $data, $model);
        }
        $old = $model->only(array_keys($data));
        $model->fill($data)->save();
        $this->catalog->audit($request, $this->auditPrefix().'.updated', $model, $old, $model->only(array_keys($data)));

        return ApiResponse::success($this->resource($model->fresh()), 'Cập nhật '.$this->label().' thành công.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $model = $this->find($id);
        Gate::authorize('delete', $model);
        $used = $model->variants()->count();
        if ($used > 0) {
            throw ValidationException::withMessages([
                'id' => ['Không thể xóa '.$this->label().' đang được dùng bởi '.$used.' biến thể. Hãy tắt trạng thái hoạt động thay vì xóa.'],
            ]);
        }
        $snapshot = $model->only(['id', 'name']);
        $this->catalog->audit($request, $this->auditPrefix().'.deleted', $model, $snapshot, null);
        $model->delete();

        return ApiResponse::success(null, 'Đã xóa '.$this->label().'.');
    }

    protected function find(int $id): Model
    {
        $class = $this->modelClass();

        return $class::withCount('variants')->findOrFail($id);
    }

    protected function resource(Model $model): array
    {
        $resource = $this->resourceClass();
        if (! isset($model->variants_count)) {
            $model->loadCount('variants');
        }

        return (new $resource($model))->resolve();
    }
}
