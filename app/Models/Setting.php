<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Chỉ chứa cấu hình không bí mật; secret nằm trong .env.
 */
class Setting extends Model
{
    use HasFactory;

    protected $table = 'settings';

    protected $fillable = ['key', 'value', 'group', 'type', 'is_public', 'description'];

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
        ];
    }
}
