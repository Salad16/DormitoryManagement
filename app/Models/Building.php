<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    protected $fillable = ['name', 'address', 'floors', 'description', 'image_path'];

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class);
    }
}
