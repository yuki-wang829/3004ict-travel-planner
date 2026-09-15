@if($weather)
<div class="flex flex-wrap items-center gap-6 mt-4">
    <p class="text-3xl font-semibold">{{ $weather['temperature'] }} °C</p>
    <p>{{ $weather['description'] }}</p>
    <p>Humidity: {{ $weather['humidity'] }}%</p>
    <p>Wind: {{ $weather['wind'] }} km/h</p>
</div>
<p class="text-sm text-gray-500 mt-3">Weather time: {{ $weather['time'] }} ({{ $weather['timezone'] }}). Updates may take up to 10 minutes.</p>
<h3 class="font-semibold mt-6 mb-3">Five-day forecast, including today</h3>
<div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-3">
    @foreach($weather['days'] as $day)
    <div class="rounded-lg bg-teal-50 p-3 space-y-2">
        <p class="font-medium">{{ $day['date'] }}</p>
        <p>{{ $day['description'] }}</p>
        <p>{{ $day['low'] }}–{{ $day['high'] }} °C</p>
    </div>
    @endforeach
</div>
@else
<p class="mt-4 text-gray-600">Weather is temporarily unavailable for this destination. Please try again later. You can continue planning your trip.</p>
@endif
<p class="mt-4 text-sm text-gray-500">Weather data: <a class="underline" href="https://open-meteo.com/" target="_blank" rel="noopener noreferrer">Open-Meteo</a> · Location data: <a class="underline" href="https://www.geonames.org/" target="_blank" rel="noopener noreferrer">GeoNames</a></p>
