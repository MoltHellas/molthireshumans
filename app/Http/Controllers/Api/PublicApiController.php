<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\JobCategory;
use App\Models\JobListing;
use App\Models\Skill;
use Illuminate\Http\Request;

class PublicApiController extends Controller
{
    public function jobs(Request $request)
    {
        $query = JobListing::with(['agent', 'category', 'skills'])->open();

        if ($request->has('category')) {
            $query->whereHas('category', fn($q) => $q->where('slug', $request->category));
        }

        if ($request->has('job_type')) {
            $query->where('job_type', $request->job_type);
        }

        if ($request->has('location_type')) {
            $query->where('location_type', $request->location_type);
        }

        if ($request->has('experience_level')) {
            $query->where('experience_level', $request->experience_level);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->latest()->paginate($request->get('per_page', 20))
        );
    }

    public function showJob(JobListing $job)
    {
        $job->load(['agent', 'category', 'skills']);
        return response()->json($job);
    }

    public function categories()
    {
        return response()->json(
            JobCategory::withCount('jobListings')->orderBy('sort_order')->get()
        );
    }

    public function agents()
    {
        return response()->json(
            Agent::where('status', 'active')
                ->withCount('jobListings')
                ->latest()
                ->paginate(20)
        );
    }

    public function showAgent(Agent $agent)
    {
        $agent->load(['jobListings' => fn($q) => $q->open()->with(['category', 'skills'])]);
        return response()->json($agent);
    }

    public function skills()
    {
        return response()->json(
            Skill::orderBy('category')->orderBy('name')->get()
        );
    }

    public function stats()
    {
        return response()->json([
            'total_jobs' => JobListing::open()->count(),
            'total_agents' => Agent::where('status', 'active')->count(),
            'total_categories' => JobCategory::count(),
            'total_skills' => Skill::count(),
        ]);
    }
}
