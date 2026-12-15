<?php
namespace App\Http\Requests\Api\V1\Admin;
class StoreWarehouseRequest extends WarehouseRequest
{
    public function rules(): array { return $this->baseRules(true); }
}
