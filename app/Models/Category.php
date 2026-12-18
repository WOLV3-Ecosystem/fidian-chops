<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = ['slug', 'title', 'sort'];

    public function items(): HasMany { return $this->hasMany(MenuItem::class); }
}
