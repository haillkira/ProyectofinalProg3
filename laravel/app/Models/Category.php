<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    public $timestamps = false;
    protected $fillable = ['name'];
    /** Relación usada para conteos y para impedir borrar categorías con publicaciones. */
    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }
}
