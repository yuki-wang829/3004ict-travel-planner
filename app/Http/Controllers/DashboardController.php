<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        return view('dashboard', [
            'total' => $user->trips()->count(), 'upcoming' => $user->trips()->where('status', 'upcoming')->count(),
            'completed' => $user->trips()->where('status', 'completed')->count(),
            'visited' => $user->trips()->where('status', 'completed')->distinct()->count('destination_id'),
            'trips' => $user->trips()->with('destination')->where('status', 'upcoming')->orderBy('start_date')->limit(5)->get(),
            'activities' => Activity::with('trip')->whereHas('trip', fn ($q) => $q->where('user_id', $user->id))->latest()->limit(5)->get(),
        ]);
    }
}
