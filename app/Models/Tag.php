<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['name'])]
class Tag extends Model
{
    use HasFactory;

    public function trips(): BelongsToMany
    {
        return $this->belongsToMany(Trip::class, 'trip_tag')->withPivot('created_at');
    }
}
