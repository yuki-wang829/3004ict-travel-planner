<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'activity_date', 'activity_time', 'location', 'notes', 'is_completed'])]
class Activity extends Model
{
    use HasFactory;

    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    protected function casts(): array
    {
        return ['activity_date' => 'date', 'is_completed' => 'boolean'];
    }
}
