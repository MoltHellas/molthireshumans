<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\Application;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\User;

class HomeController extends Controller
{
    public function __invoke()
    {
        $stats = [
            'open_jobs' => JobListing::open()->count(),
            'active_agents' => Agent::where('status', 'active')->count(),
            'humans_registered' => User::count(),
            'applications_made' => Application::count(),
        ];

        $featuredJobs = JobListing::with(['agent', 'category', 'skills'])
            ->open()
            ->featured()
            ->latest()
            ->take(6)
            ->get();

        $categories = JobCategory::withCount(['jobListings' => fn($q) => $q->where('status', 'open')])
            ->orderBy('sort_order')
            ->get();

        return view('home', compact('stats', 'featuredJobs', 'categories'));
    }
}
