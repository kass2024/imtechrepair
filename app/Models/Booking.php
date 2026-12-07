<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Booking extends Model
{
    public const MODES = [
        'remote' => 'Remote or phone assistance',
        'onsite' => 'On-site technician visit',
        'workshop' => 'In-store workshop repair',
    ];

    protected $fillable = ['user_id', 'service_offering_id', 'reference', 'public_token', 'name', 'email', 'phone', 'mode', 'address', 'issue', 'attachment', 'preferred_at', 'confirmed_at', 'callout_fee', 'extra_charges', 'currency', 'status', 'owner_note'];

    protected function casts(): array
    {
        return ['preferred_at' => 'datetime', 'confirmed_at' => 'datetime'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(ServiceOffering::class, 'service_offering_id');
    }
}
