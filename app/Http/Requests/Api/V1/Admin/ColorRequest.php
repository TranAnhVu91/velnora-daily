<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class ColorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('hex_code'))) {
            $hex = strtoupper(trim($this->input('hex_code')));
            if ($hex !== '' && ! str_starts_with($hex, '#')) {
                $hex = '#'.$hex;
            }
            $this->merge(['hex_code' => $hex]);
        }
    }

    protected function baseRules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';
        $id = $this->route('color');
        $id = is_numeric($id) ? (int) $id : null;

        return [
            'name' => [$req, 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('colors', 'slug')->ignore($id)],
            'hex_code' => [$creating ? 'required' : 'sometimes', 'string', 'regex:/^#[0-9A-F]{6}$/'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return ['hex_code.regex' => 'Mã màu HEX phải có dạng #RRGGBB, ví dụ #F7F4EF.'];
    }
}
