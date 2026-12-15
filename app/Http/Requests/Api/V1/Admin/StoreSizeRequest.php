<?php

namespace App\Http\Requests\Api\V1\Admin;

class StoreSizeRequest extends SizeRequest
{
    public function rules(): array
    {
        return $this->baseRules(true);
    }
}
