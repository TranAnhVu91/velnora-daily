<?php

namespace App\Http\Requests\Api\V1\Admin;

class StoreVariantRequest extends VariantRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }
}
