<?php

namespace App\Http\Requests;

use App\Models\Trip;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TripRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($trip = $this->route('trip')) {
            Gate::authorize('update', $trip);
        }

        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'destination_id' => ['required', 'integer', 'exists:destinations,id'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', Rule::in(Trip::STATUSES)],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'tags' => ['sometimes', 'array', 'max:20'], 'tags.*' => ['integer', 'distinct', 'exists:tags,id'],
        ];
    }

    /**
     * Prevent a trip date change from leaving existing activities outside the trip period.
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $trip = $this->route('trip');
            if ($trip && ! $validator->errors()->hasAny(['start_date', 'end_date']) && $trip->activities()->where(function ($q) {
                $q->where('activity_date', '<', $this->input('start_date'))->orWhere('activity_date', '>', $this->input('end_date'));
            })->exists()) {
                $validator->errors()->add('start_date', 'The trip dates must include all existing activities. Change those activities first.');
            }
        }];
    }
}
