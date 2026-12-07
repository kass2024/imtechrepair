<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreChatConversation extends Model
{
    protected $fillable = ['subject', 'reviewed_at'];

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function turns(): HasMany
    {
        return $this->hasMany(StoreChatTurn::class);
    }
}
