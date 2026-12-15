<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateCollectionRequest extends CollectionRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
