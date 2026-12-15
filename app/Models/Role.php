<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'guard_name', 'description'];

    public function permissions(): BelongsToMany { return $this->belongsToMany(Permission::class, 'role_has_permissions'); }
        public function users(): MorphToMany { return $this->morphedByMany(User::class, 'model', 'model_has_roles'); }
}
