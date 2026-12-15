<?php

namespace App\Http\Requests\Api\V1\Admin;

class StoreCategoryRequest extends CategoryRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }
}
