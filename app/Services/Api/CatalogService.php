<?php

namespace App\Services\Api;

use App\Models\Brand;
use App\Models\Category;
use App\Models\ActivityLog;
use App\Models\Collection;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Category / Brand / Collection: slug duy nhất (kể cả soft-deleted), chống vòng lặp cha-con. */
class CatalogService
{
    public function uniqueSlug(string $modelClass, string $base, ?int $ignoreId = null): string
    {
        $base = Str::slug($base) ?: 'muc';
        $slug = $base;
        $i = 2;
        $query = in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)
            ? $modelClass::withTrashed() : $modelClass::query();
        while ((clone $query)->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function prepareSlug(string $modelClass, array $data, ?Model $existing = null): array
    {
        if (empty($data['slug']) && ! empty($data['name'])) {
            $data['slug'] = $this->uniqueSlug($modelClass, $data['name'], $existing?->id);
        }

        return $data;
    }

    /** Danh mục không được là cha của chính nó hoặc hậu duệ của nó. */
    public function assertValidParent(?int $parentId, ?int $categoryId): void
    {
        if ($parentId === null) {
            return;
        }
        if ($categoryId !== null && $parentId === $categoryId) {
            throw ValidationException::withMessages(['parent_id' => ['Danh mục không thể là danh mục cha của chính nó.']]);
        }
        $cursor = Category::find($parentId);
        $guard = 0;
        while ($cursor !== null && $guard++ < 50) {
            if ($categoryId !== null && $cursor->id === $categoryId) {
                throw ValidationException::withMessages(['parent_id' => ['Danh mục cha tạo vòng lặp phân cấp.']]);
            }
            $cursor = $cursor->parent_id ? Category::find($cursor->parent_id) : null;
        }
    }

    /** Audit thao tác catalog nhạy cảm (không ghi secret). */
    public function audit(Request $request, string $action, Model $model, ?array $old, ?array $new): void
    {
        ActivityLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'subject_type' => $model::class,
            'subject_id' => $model->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 255),
        ]);
    }

    public static function modelFor(string $type): string
    {
        return match ($type) {
            'category' => Category::class,
            'brand' => Brand::class,
            'collection' => Collection::class,
        };
    }
}
