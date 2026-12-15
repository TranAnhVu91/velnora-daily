<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\StoreBrandRequest;
use App\Http\Requests\Api\V1\Admin\UpdateBrandRequest;
use App\Http\Resources\Api\V1\BrandResource;
use App\Models\Brand;

class BrandController extends TaxonomyController
{
    protected function modelClass(): string
    {
        return Brand::class;
    }

    protected function resourceClass(): string
    {
        return BrandResource::class;
    }

    protected function label(): string
    {
        return 'thương hiệu';
    }

    protected function storeRequestClass(): string
    {
        return StoreBrandRequest::class;
    }

    protected function updateRequestClass(): string
    {
        return UpdateBrandRequest::class;
    }
}
