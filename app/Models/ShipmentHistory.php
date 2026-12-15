<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShipmentHistory extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['shipment_id', 'from_status', 'to_status', 'location', 'note', 'changed_by'];

    public function shipment(): BelongsTo { return $this->belongsTo(Shipment::class); }
        public function changer(): BelongsTo { return $this->belongsTo(User::class, 'changed_by'); }
}
