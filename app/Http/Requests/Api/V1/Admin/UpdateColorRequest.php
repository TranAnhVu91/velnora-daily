<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateColorRequest extends ColorRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
