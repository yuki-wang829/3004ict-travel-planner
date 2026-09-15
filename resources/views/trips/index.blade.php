<x-page title="My Trips">
<div class="flex justify-between items-center">
<p class="text-gray-600">View and manage all your trips.</p>
<a class="btn" href="{{ route('trips.create') }}">+ New trip</a>
</div>
<form method="GET" class="panel grid md:grid-cols-4 gap-4">
<label>Search<input class="field" name="q" value="{{ request('q') }}" maxlength="150" placeholder="Title or destination">
</label>
<label>Status<select class="field" name="status">
<option value="">All statuses</option>@foreach(\App\Models\Trip::STATUSES as $status)<option value="{{ $status }}" @selected(request('status')===$status)>{{ ucfirst($status) }}</option>@endforeach</select>
</label>
<label>Sort by<select name="sort" class="field">
<option value="newest">Start date (newest)</option>
<option value="oldest" @selected(request('sort')==='oldest')>Start date (oldest)</option>
</select>
</label>
<div class="flex items-end gap-3">
<button class="btn">Search</button>
<a class="underline py-3" href="{{ route('trips.index') }}">Reset</a>
</div>
</form>
@forelse($trips as $trip)<article class="panel flex flex-col md:flex-row gap-6">@if($trip->cover_image)<img class="w-full md:w-40 h-32 object-cover rounded-lg" src="{{ route('trips.cover',$trip) }}" alt="Cover for {{ $trip->title }}">@else<div class="w-full md:w-40 h-32 rounded-lg bg-teal-50 flex items-center justify-center text-teal-700">Your next journey</div>@endif
<div class="flex-1 space-y-2">
<h2 class="text-xl font-semibold">
<a href="{{ route('trips.show',$trip) }}">{{ $trip->title }}</a>
</h2>
<p>{{ $trip->destination->city }}, {{ $trip->destination->country }}</p>
<p class="text-gray-600">{{ $trip->start_date->format('d M Y') }} – {{ $trip->end_date->format('d M Y') }}</p>
<div class="flex flex-wrap gap-2">@foreach($trip->tags as $tag)<span class="badge">{{ $tag->name }}</span>@endforeach</div>
</div>
<div class="space-y-3">
<p class="badge">{{ ucfirst($trip->status) }}</p>
<a class="block underline" href="{{ route('trips.show',$trip) }}">View trip</a>
<a class="block underline" href="{{ route('trips.edit',$trip) }}">Edit trip</a>
<x-trip-delete :trip="$trip"/>
</div>
</article>@empty<div class="panel">
<h2 class="font-semibold">No trips found</h2>
<p class="mt-2 text-gray-600">Create your first trip or try a different search.</p>
</div>@endforelse
{{ $trips->links() }}</x-page>