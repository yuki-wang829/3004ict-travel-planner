<?php

namespace App\Http\Controllers;

use App\Http\Requests\TripRequest;
use App\Models\Destination;
use App\Models\Tag;
use App\Models\Trip;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TripController extends Controller
{
    /**
     * Keep the search inside the owner relationship so OR conditions cannot expose other users’ trips.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:150'], 'status' => ['nullable', Rule::in(Trip::STATUSES)], 'sort' => ['nullable', Rule::in(['newest', 'oldest'])], 'page' => ['nullable', 'integer', 'min:1']]);
        $query = $request->user()->trips()->with(['destination', 'tags']);
        $search = $filters['q'] ?? null;
        if ($search !== null && $search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")->orWhereHas('destination', function ($d) use ($search) {
                    $d->where('city', 'like', "%{$search}%")->orWhere('country', 'like', "%{$search}%");
                });
            });
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }
        $trips = $query->orderBy('start_date', ($filters['sort'] ?? 'newest') === 'oldest' ? 'asc' : 'desc')->orderBy('id')->paginate(6)->withQueryString();

        return view('trips.index', compact('trips'));
    }

    public function create(): View
    {
        return view('trips.form', ['trip' => new Trip, 'destinations' => Destination::orderBy('city')->get(), 'tags' => Tag::orderBy('name')->get()]);
    }

    /**
     * Save the trip and tag links together; remove the uploaded file if the database transaction fails.
     */
    public function store(TripRequest $request): RedirectResponse
    {
        $data = $request->safe()->except(['tags', 'cover_image']);
        $path = $request->file('cover_image')?->store('trip-covers', 'local');
        if ($path) {
            $data['cover_image'] = $path;
        }
        try {
            $trip = DB::transaction(function () use ($request, $data) {
                $trip = $request->user()->trips()->create($data);
                $trip->tags()->sync($request->validated('tags', []));

                return $trip;
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            } throw $e;
        }

        return to_route('trips.show', $trip)->with('success', 'Trip created.');
    }

    public function show(Trip $trip): View
    {
        Gate::authorize('view', $trip);
        $trip->load(['destination', 'tags', 'activities' => fn ($q) => $q->orderBy('activity_date')->orderBy('activity_time')->orderBy('id')]);

        return view('trips.show', compact('trip'));
    }

    public function edit(Trip $trip): View
    {
        Gate::authorize('update', $trip);
        $trip->load('tags');

        return view('trips.form', ['trip' => $trip, 'destinations' => Destination::orderBy('city')->get(), 'tags' => Tag::orderBy('name')->get()]);
    }

    /**
     * Retain the previous cover until the trip and its tag links have been saved successfully.
     */
    public function update(TripRequest $request, Trip $trip): RedirectResponse
    {
        $data = $request->safe()->except(['tags', 'cover_image']);
        $old = $trip->cover_image;
        $path = $request->file('cover_image')?->store('trip-covers', 'local');
        if ($path) {
            $data['cover_image'] = $path;
        }
        try {
            DB::transaction(function () use ($request, $trip, $data) {
                $trip->update($data);
                $trip->tags()->sync($request->validated('tags', []));
            });
        } catch (\Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            } throw $e;
        }
        if ($path && $old) {
            Storage::disk('local')->delete($old);
        }

        return to_route('trips.show', $trip)->with('success', 'Trip updated.');
    }

    public function destroy(Trip $trip): RedirectResponse
    {
        Gate::authorize('delete', $trip);
        $path = $trip->cover_image;
        $trip->delete();
        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return to_route('trips.index')->with('success', 'Trip deleted.');
    }

    /**
     * Serve covers through the ownership policy rather than a publicly accessible storage URL.
     */
    public function cover(Trip $trip): StreamedResponse
    {
        Gate::authorize('view', $trip);
        abort_unless($trip->cover_image && Storage::disk('local')->exists($trip->cover_image), 404);

        return Storage::disk('local')->response($trip->cover_image, null, ['X-Content-Type-Options' => 'nosniff']);
    }
}
