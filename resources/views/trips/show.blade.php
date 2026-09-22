<x-page :title="$trip->title">
<div class="flex flex-wrap gap-5 items-center">
<a class="underline" href="{{ route('trips.index') }}">← My trips</a>
<a class="btn" href="{{ route('trips.edit',$trip) }}">Edit trip</a>
<x-trip-delete :trip="$trip"/>
</div>
<div class="panel grid md:grid-cols-3 gap-6">@if($trip->cover_image)<img class="w-full h-56 object-cover rounded-lg" src="{{ route('trips.cover',$trip) }}" alt="Cover for {{ $trip->title }}">@else<div class="bg-teal-50 text-teal-700 rounded-lg h-56 flex items-center justify-center">Your next journey</div>@endif<div class="space-y-4">
<h2 class="text-xl font-semibold">{{ $trip->destination->city }}, {{ $trip->destination->country }}</h2>
<p>{{ $trip->start_date->format('d M Y') }} – {{ $trip->end_date->format('d M Y') }}</p>
<p class="badge">{{ ucfirst($trip->status) }}</p>
<div class="flex flex-wrap gap-2">@foreach($trip->tags as $tag)<span class="badge">{{ $tag->name }}</span>@endforeach</div>
</div>
<div>
<h2 class="font-semibold mb-3">Description</h2>
<p class="whitespace-pre-line">{{ $trip->description ?: 'No description added.' }}</p>
</div>
</div>

<section class="panel">
<h2 class="text-xl font-semibold mb-5">Activities</h2>
<div class="space-y-4">@forelse($trip->activities as $activity)
<div class="border rounded-lg p-4 space-y-3">
<div class="flex flex-wrap gap-4 items-center">
<label class="flex gap-2 items-center">
<input type="checkbox" class="activity-completion" data-url="{{ route('activities.completion',$activity) }}" @checked($activity->is_completed) aria-label="Mark {{ $activity->title }} completed">
<span class="font-semibold">{{ $activity->title }}</span>
</label>
<span>{{ $activity->activity_date->format('d M Y') }} {{ $activity->activity_time ? substr($activity->activity_time,0,5) : '' }}</span>
<span class="text-gray-600">{{ $activity->location }}</span>
<span class="completion-status text-sm text-teal-700">{{ $activity->is_completed ? 'Completed' : 'Planned' }}</span>
</div>
@if($activity->notes)<p class="whitespace-pre-line text-gray-600">{{ $activity->notes }}</p>@endif
<details @if(old('_form') === 'activity-'.$activity->id) open @endif>
<summary class="cursor-pointer underline">Edit activity</summary>
<form class="mt-4 space-y-4" method="POST" action="{{ route('activities.update',$activity) }}">@csrf @method('PUT') @include('activities.form',['activity'=>$activity])<button class="btn">Save activity</button>
</form>
</details>
<form method="POST" action="{{ route('activities.destroy',$activity) }}" onsubmit="return confirm('Delete this activity?')">@csrf @method('DELETE')<button class="underline text-red-700">Delete activity</button>
</form>
</div>
@empty<p class="text-gray-600">No activities yet. Add your first stop below.</p>@endforelse</div>
<details class="mt-6 border-t pt-5" @if($trip->activities->isEmpty() || old('_form') === 'activity-new') open @endif>
<summary class="cursor-pointer font-semibold">+ Add activity</summary>
<form class="mt-4 space-y-4" method="POST" action="{{ route('activities.store',$trip) }}">@csrf @include('activities.form',['activity'=>null])<button class="btn">Add activity</button>
</form>
</details>
<p id="activity-feedback" class="mt-4 text-sm" role="status" aria-live="polite">
</p>
</section>
<section class="panel">
    <h2 class="text-xl font-semibold">Recent weather in {{ $trip->destination->city }}</h2>
    <p class="text-gray-600 mt-2">Current conditions and the next five days, including today. This is not a forecast for your trip dates.</p>
    <div id="trip-weather" data-url="{{ route('trips.weather', $trip) }}" aria-live="polite">
        <p class="mt-4">Loading destination weather…</p>
    </div>
    <noscript><a class="underline" href="{{ route('trips.weather', $trip) }}">View destination weather</a></noscript>
</section>
</x-page>