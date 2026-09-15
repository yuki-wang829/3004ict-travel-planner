<x-page title="Destinations & Tags">
<p class="text-gray-600">Choose these destinations and tags when planning a trip.</p>
<div class="grid lg:grid-cols-2 gap-6">
<section class="panel space-y-5">
<h2 class="text-xl font-semibold">Destinations</h2>
@foreach($destinations as $destination)<div class="border-b pb-4">
<h3 class="font-medium">{{ $destination->city }}, {{ $destination->country }}</h3>
<p class="text-gray-600">{{ $destination->description }}</p>
@if(auth()->user()->role==='admin')<details class="mt-2">
<summary class="underline cursor-pointer">Edit</summary>
<form method="POST" action="{{ route('admin.destinations.update',$destination) }}" class="space-y-3">@csrf @method('PUT')<label class="block">City<input class="field" name="city" value="{{ $destination->city }}" required maxlength="100">
</label>
<label class="block">Country<input class="field" name="country" value="{{ $destination->country }}" required maxlength="100">
</label>
<label class="block">Description<textarea name="description" class="field" maxlength="2000">{{ $destination->description }}</textarea>
</label>
<button class="btn">Save destination</button>
</form>
</details>
<form class="mt-2" method="POST" action="{{ route('admin.destinations.destroy',$destination) }}" onsubmit="return confirm('Delete this destination?')">@csrf @method('DELETE')<button class="text-red-700 underline">Delete</button>
</form>@endif</div>@endforeach
@if(auth()->user()->role==='admin')<h3 class="font-semibold">Add destination</h3>
<form method="POST" action="{{ route('admin.destinations.store') }}" class="space-y-4">@csrf<label class="block">City *<input class="field" name="city" required maxlength="100">
</label>
<label class="block">Country *<input class="field" name="country" required maxlength="100">
</label>
<label class="block">Description<textarea class="field" name="description" maxlength="2000">
</textarea>
</label>
<button class="btn">Add destination</button>
</form>@endif</section>
<section class="panel space-y-5">
<h2 class="text-xl font-semibold">Tags</h2>@foreach($tags as $tag)<div class="border-b pb-3">
<span class="badge">{{ $tag->name }}</span>@if(auth()->user()->role==='admin')<details class="mt-2">
<summary class="underline cursor-pointer">Edit</summary>
<form class="space-y-3" method="POST" action="{{ route('admin.tags.update',$tag) }}">@csrf @method('PUT')<label class="block">Name<input class="field" name="name" value="{{ $tag->name }}" required maxlength="50">
</label>
<button class="btn">Save tag</button>
</form>
</details>
<form class="mt-2" method="POST" action="{{ route('admin.tags.destroy',$tag) }}" onsubmit="return confirm('Delete this tag?')">@csrf @method('DELETE')<button class="text-red-700 underline">Delete</button>
</form>@endif</div>@endforeach
@if(auth()->user()->role==='admin')<form class="space-y-4" method="POST" action="{{ route('admin.tags.store') }}">@csrf<label class="block">New tag *<input class="field" name="name" required maxlength="50">
</label>
<button class="btn">Add tag</button>
</form>@endif</section>
</div>
</x-page>