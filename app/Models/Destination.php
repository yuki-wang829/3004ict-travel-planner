<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['city', 'country', 'description'])]
class Destination extends Model
{
    use HasFactory;

    public function trips(): HasMany
    {
        return $this->hasMany(Trip::class);
    }
}
