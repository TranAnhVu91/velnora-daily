<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Requests\Api\V1\Admin\StoreSizeRequest;
use App\Http\Requests\Api\V1\Admin\UpdateSizeRequest;
use App\Http\Resources\Api\V1\SizeResource;
use App\Models\Size;

class SizeController extends VariantAttributeController
{
    protected function modelClass(): string
    {
        return Size::class;
    }

    protected function resourceClass(): string
    {
        return SizeResource::class;
    }

    protected function label(): string
    {
        return 'kích thước';
    }

    protected function auditPrefix(): string
    {
        return 'sizes';
    }

    protected function storeRequestClass(): string
    {
        return StoreSizeRequest::class;
    }

    protected function updateRequestClass(): string
    {
        return UpdateSizeRequest::class;
    }
}
