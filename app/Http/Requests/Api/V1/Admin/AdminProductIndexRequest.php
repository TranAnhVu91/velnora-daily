<?php

namespace App\Http\Requests\Api\V1\Admin;

use App\Http\Requests\Api\V1\ProductIndexRequest;
use Illuminate\Validation\Rule;

class AdminProductIndexRequest extends ProductIndexRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'status' => ['nullable', Rule::in(['draft', 'active', 'inactive', 'archived'])],
            'trashed' => ['nullable', Rule::in(['with', 'only'])],
        ]);
    }
}
