<?php

namespace App\Http\Requests\Api\V1\Admin;

class UpdateSizeRequest extends SizeRequest
{
    public function rules(): array
    {
        return $this->baseRules(false);
    }
}
