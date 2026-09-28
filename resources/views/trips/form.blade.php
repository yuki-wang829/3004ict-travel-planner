<x-page :title="$trip->exists ? 'Edit Trip' : 'Create Trip'">
<a class="underline" href="{{ route('trips.index') }}">My Trips</a>
<form class="panel space-y-6" method="POST" enctype="multipart/form-data" action="{{ $trip->exists ? route('trips.update',$trip) : route('trips.store') }}">@csrf @if($trip->exists) @method('PUT') @endif
<div class="grid md:grid-cols-2 gap-8">
<div class="space-y-5">
<label class="block">Trip title *<input class="field" name="title" required maxlength="150" value="{{ old('title',$trip->title) }}" placeholder="e.g. Japan Holiday">
</label>
<label class="block">Destination *<select class="field" name="destination_id" required>
<option value="">Select a destination</option>@foreach($destinations as $destination)<option value="{{ $destination->id }}" @selected(old('destination_id',$trip->destination_id)==$destination->id)>{{ $destination->city }}, {{ $destination->country }}</option>@endforeach</select>
</label>
<div class="grid sm:grid-cols-2 gap-4">
<label>Start date *<input type="date" class="field" name="start_date" required value="{{ old('start_date',$trip->start_date?->format('Y-m-d')) }}">
</label>
<label>End date *<input type="date" class="field" name="end_date" required value="{{ old('end_date',$trip->end_date?->format('Y-m-d')) }}">
</label>
</div>
<label class="block">Status *<select name="status" class="field" required>@foreach(\App\Models\Trip::STATUSES as $status)<option value="{{ $status }}" @selected(old('status',$trip->status ?? 'planning')===$status)>{{ ucfirst($status) }}</option>@endforeach</select>
</label>
<label class="block">Cover image<input type="file" class="field" name="cover_image" accept="image/png,image/jpeg">
<span class="text-sm text-gray-500">PNG or JPG, up to 2 MB. Leave empty to keep the current image.</span>
</label>@if($trip->cover_image)<img class="h-32 rounded-lg" src="{{ route('trips.cover',$trip) }}" alt="Current cover">@endif</div>
<div class="space-y-5">
<label class="block">Description<textarea class="field" name="description" rows="8" maxlength="5000">{{ old('description',$trip->description) }}</textarea>
</label>
<fieldset>
<legend class="mb-3">Tags</legend>
<div class="grid grid-cols-2 gap-4">@foreach($tags as $tag)<label class="flex items-center gap-2">
<input type="checkbox" name="tags[]" value="{{ $tag->id }}" @checked(in_array($tag->id,(session()->hasOldInput() ? (array) old('tags',[]) : ($trip->exists ? $trip->tags->modelKeys() : []))))>{{ $tag->name }}</label>@endforeach</div>
</fieldset>
</div>
</div>
<div class="flex gap-4 pt-4 border-t">
<button class="btn">{{ $trip->exists ? 'Update trip' : 'Create trip' }}</button>
<a class="py-3 underline" href="{{ $trip->exists ? route('trips.show',$trip) : route('trips.index') }}">Cancel</a>
</div>
</form>
</x-page>