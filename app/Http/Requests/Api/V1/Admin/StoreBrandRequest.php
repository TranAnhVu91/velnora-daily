<?php

namespace App\Http\Requests\Api\V1\Admin;

class StoreBrandRequest extends BrandRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }
}
