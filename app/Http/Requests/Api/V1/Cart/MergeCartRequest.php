<?php

namespace App\Http\Requests\Api\V1\Cart;

use Illuminate\Foundation\Http\FormRequest;

class MergeCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Có thể gửi qua body hoặc header X-Guest-Token.
            'guest_token' => ['nullable', 'string', 'max:255'],
        ];
    }
}
