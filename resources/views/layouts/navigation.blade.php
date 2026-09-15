<nav class="bg-white border-b border-gray-200">
<div class="max-w-7xl mx-auto px-4 py-5 flex flex-wrap items-center gap-6">
<a href="{{ route('dashboard') }}" class="text-xl font-bold text-teal-800">Travel Planner</a>
<a href="{{ route('dashboard') }}" class="hover:underline">Dashboard</a>
<a href="{{ route('trips.index') }}" class="hover:underline">My Trips</a>
<a href="{{ route('profile.edit') }}" class="hover:underline">Profile</a>
<a class="hover:underline" href="{{ route('references.index') }}">Destinations &amp; Tags</a>@if(auth()->user()->role==='admin')<a href="{{ route('admin.index') }}">Admin</a>@endif
<span class="sm:ml-auto">Hi, {{ Auth::user()->name }}</span>
<form method="POST" action="{{ route('logout') }}">@csrf<button class="text-gray-600 underline">Log out</button>
</form>
</div>
</nav>