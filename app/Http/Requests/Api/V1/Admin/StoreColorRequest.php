<?php

namespace App\Http\Requests\Api\V1\Admin;

class StoreColorRequest extends ColorRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }
}
