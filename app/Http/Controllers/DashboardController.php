<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\JobListing;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = auth()->user();

        $stats = [
            'total_applications' => $user->applications()->count(),
            'pending_applications' => $user->applications()->where('status', 'pending')->count(),
            'accepted_applications' => $user->applications()->where('status', 'accepted')->count(),
            'saved_jobs' => $user->savedJobs()->count(),
        ];

        $recentApplications = $user->applications()
            ->with(['jobListing.agent'])
            ->latest()
            ->take(5)
            ->get();

        $savedJobs = $user->savedJobs()
            ->with(['agent', 'category'])
            ->take(5)
            ->get();

        return view('dashboard', compact('stats', 'recentApplications', 'savedJobs'));
    }
}
