<?php
namespace App\Http\Requests\Api\V1\Admin;
class UpdateWarehouseRequest extends WarehouseRequest
{
    public function rules(): array { return $this->baseRules(false); }
}
