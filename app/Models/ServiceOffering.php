<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceOffering extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'icon', 'remote', 'onsite', 'workshop', 'active'];

    protected function casts(): array
    {
        return ['remote' => 'boolean', 'onsite' => 'boolean', 'workshop' => 'boolean', 'active' => 'boolean'];
    }
}
