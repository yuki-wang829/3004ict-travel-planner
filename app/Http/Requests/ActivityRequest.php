<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class ActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $trip = $this->route('trip') ?? $this->route('activity')->trip;
        Gate::authorize('update', $trip);

        return true;
    }

    public function rules(): array
    {
        $trip = $this->route('trip') ?? $this->route('activity')->trip;

        return [
            'title' => ['required', 'string', 'max:150'],
            'activity_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$trip->start_date->format('Y-m-d'), 'before_or_equal:'.$trip->end_date->format('Y-m-d')],
            'activity_time' => ['nullable', 'date_format:H:i'], 'location' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:2000'], 'is_completed' => ['required', 'boolean'],
        ];
    }
}
