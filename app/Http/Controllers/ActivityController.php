<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivityRequest;
use App\Models\Activity;
use App\Models\Trip;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActivityController extends Controller
{
    public function store(ActivityRequest $request, Trip $trip): RedirectResponse
    {
        $trip->activities()->create($request->validated());

        return to_route('trips.show', $trip)->with('success', 'Activity added.');
    }

    public function update(ActivityRequest $request, Activity $activity): RedirectResponse
    {
        $activity->update($request->validated());

        return to_route('trips.show', $activity->trip)->with('success', 'Activity updated.');
    }

    public function destroy(Activity $activity): RedirectResponse
    {
        Gate::authorize('update', $activity->trip);
        $trip = $activity->trip;
        $activity->delete();

        return to_route('trips.show', $trip)->with('success', 'Activity deleted.');
    }

    public function completion(Request $request, Activity $activity): JsonResponse
    {
        Gate::authorize('update', $activity->trip);
        $data = $request->validate(['is_completed' => ['required', 'boolean']]);
        $activity->update($data);

        return response()->json(['is_completed' => $activity->is_completed]);
    }
}
