@props(['title'])
<x-app-layout><x-slot name="header"><h1 class="text-2xl font-semibold text-gray-900">{{ $title }}</h1></x-slot>
<div class="max-w-7xl mx-auto px-4 sm:px-6 py-8 space-y-6">
@if(session('success'))<div role="status" class="rounded-lg bg-green-50 text-green-900 p-4">{{ session('success') }}</div>@endif
@if($errors->any())<div role="alert" class="rounded-lg bg-red-50 text-red-800 p-4"><p class="font-semibold">Please check the following:</p><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
{{ $slot }}</div></x-app-layout>