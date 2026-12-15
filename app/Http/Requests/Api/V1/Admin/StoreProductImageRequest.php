<?php

namespace App\Http\Requests\Api\V1\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/** Ảnh: JPG/PNG/WebP thật (mimes + mimetypes + image), tối đa 5MB/ảnh. */
class StoreProductImageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('is_primary') && is_string($this->input('is_primary'))) {
            $this->merge(['is_primary' => filter_var($this->input('is_primary'), FILTER_VALIDATE_BOOLEAN)]);
        }
    }

    public function rules(): array
    {
        $file = ['file', 'image', 'mimes:jpg,jpeg,png,webp',
            'mimetypes:image/jpeg,image/png,image/webp', 'max:5120'];

        return [
            'image' => array_merge(['required_without:images', 'nullable'], $file),
            'images' => ['required_without:image', 'nullable', 'array', 'max:20'],
            'images.*' => $file,
            'alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:10000'],
            'is_primary' => ['nullable', 'boolean'],
            'product_variant_id' => ['nullable', 'integer',
                Rule::exists('product_variants', 'id')->where('product_id', (int) $this->route('product'))],
        ];
    }

    /** Kiểm tra nội dung thật của file (không tin đuôi/MIME client khai). */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $files = [];
            if ($this->file('image')) {
                $files['image'] = $this->file('image');
            }
            foreach ((array) $this->file('images', []) as $i => $file) {
                $files['images.'.$i] = $file;
            }
            foreach ($files as $field => $file) {
                $info = @getimagesize($file->getRealPath());
                if ($info === false || ! in_array($info['mime'] ?? '', ['image/jpeg', 'image/png', 'image/webp'], true)) {
                    $v->errors()->add($field, 'File tải lên không phải ảnh JPG, PNG hoặc WebP hợp lệ.');
                }
            }
        });
    }
}
