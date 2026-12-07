<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = ['slug', 'title', 'body', 'published'];

    protected function casts(): array
    {
        return ['published' => 'boolean'];
    }

    public static function checkoutTerms(): ?self
    {
        return self::where('slug', 'terms-and-conditions')->where('published', true)->first();
    }

    public function version(): string
    {
        return hash('sha256', $this->title."\n".$this->body);
    }
}
