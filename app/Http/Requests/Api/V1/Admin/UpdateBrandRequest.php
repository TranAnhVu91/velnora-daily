<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateBrandRequest extends BrandRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
