<x-page title="Dashboard">
<div class="flex flex-wrap justify-between gap-4">
<div>
<h2 class="text-xl font-semibold">Welcome back, {{ auth()->user()->name }}!</h2>
<p class="text-gray-600 mt-2">Plan your trips, manage your activities and enjoy your journey.</p>
</div>
<a class="btn" href="{{ route('trips.create') }}">+ New trip</a>
</div>
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">@foreach(['Total trips'=>$total,'Upcoming trips'=>$upcoming,'Completed trips'=>$completed,'Destinations visited'=>$visited] as $label=>$value)<div class="panel">
<p class="text-3xl font-semibold">{{ $value }}</p>
<p class="mt-2 text-gray-600">{{ $label }}</p>
</div>@endforeach</div>
<div class="panel">
<h2 class="text-lg font-semibold mb-4">Upcoming trips</h2>
<div class="space-y-4">@forelse($trips as $trip)<a class="flex flex-wrap justify-between gap-3 border-b pb-3" href="{{ route('trips.show',$trip) }}">
<span class="font-medium">{{ $trip->title }}</span>
<span>{{ $trip->destination->city }}, {{ $trip->destination->country }}</span>
<span>{{ $trip->start_date->format('d M Y') }}</span>
</a>@empty<p class="text-gray-600">No upcoming trips yet. Create a trip and set its status to Upcoming.</p>@endforelse</div>
</div>
<div class="grid md:grid-cols-2 gap-6">
<div class="panel">
<h2 class="text-lg font-semibold mb-4">Recent activities</h2>@forelse($activities as $activity)<a class="block py-2 border-b" href="{{ route('trips.show',$activity->trip) }}">{{ $activity->is_completed ? '✓' : '○' }} {{ $activity->title }} <span class="text-gray-500">{{ $activity->activity_date->format('d M Y') }}</span>
</a>@empty<p class="text-gray-600">Your trip activities will appear here.</p>@endforelse</div>
<div class="panel">
<h2 class="text-lg font-semibold mb-4">Quick links</h2>
<a class="block py-2 underline" href="{{ route('trips.index') }}">My trips →</a>
<a class="block py-2 underline" href="{{ route('trips.create') }}">Plan a new trip →</a>
<a class="block py-2 underline" href="{{ route('profile.edit') }}">Profile →</a>
</div>
</div>
</x-page>