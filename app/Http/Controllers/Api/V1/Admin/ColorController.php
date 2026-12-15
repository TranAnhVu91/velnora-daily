<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\StoreColorRequest;
use App\Http\Requests\Api\V1\Admin\UpdateColorRequest;
use App\Http\Resources\Api\V1\ColorResource;
use App\Models\Color;

class ColorController extends VariantAttributeController
{
    protected function modelClass(): string
    {
        return Color::class;
    }

    protected function resourceClass(): string
    {
        return ColorResource::class;
    }

    protected function label(): string
    {
        return 'màu sắc';
    }

    protected function auditPrefix(): string
    {
        return 'colors';
    }

    protected function storeRequestClass(): string
    {
        return StoreColorRequest::class;
    }

    protected function updateRequestClass(): string
    {
        return UpdateColorRequest::class;
    }
}
