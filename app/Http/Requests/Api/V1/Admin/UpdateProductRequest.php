<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateProductRequest extends ProductRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
