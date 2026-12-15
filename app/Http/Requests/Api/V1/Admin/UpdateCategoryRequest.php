<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateCategoryRequest extends CategoryRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
