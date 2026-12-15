<?php

namespace App\Http\Requests\Api\V1\Admin;

class StoreCollectionRequest extends CollectionRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }
}
