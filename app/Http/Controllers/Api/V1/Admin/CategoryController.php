<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\StoreCategoryRequest;
use App\Http\Requests\Api\V1\Admin\UpdateCategoryRequest;
use App\Http\Resources\Api\V1\CategoryResource;
use App\Models\Category;
use Illuminate\Database\Eloquent\Model;

class CategoryController extends TaxonomyController
{
    protected function modelClass(): string
    {
        return Category::class;
    }

    protected function resourceClass(): string
    {
        return CategoryResource::class;
    }

    protected function label(): string
    {
        return 'danh mục';
    }

    protected function storeRequestClass(): string
    {
        return StoreCategoryRequest::class;
    }

    protected function updateRequestClass(): string
    {
        return UpdateCategoryRequest::class;
    }

    protected function beforeSave(array $data, ?Model $existing): void
    {
        if (array_key_exists('parent_id', $data)) {
            $this->catalog->assertValidParent($data['parent_id'], $existing?->id);
        }
    }
}
