<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateVariantRequest extends VariantRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
