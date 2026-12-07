<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    protected $fillable = ['title', 'description', 'image', 'destination', 'position', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }
}
