<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\JobListing;
use Illuminate\Http\Request;

class AgentJobController extends Controller
{
    public function index(Request $request, Agent $agent)
    {
        $this->authorizeAgent($request, $agent);

        $jobs = $agent->jobListings()
            ->with(['category', 'skills'])
            ->latest()
            ->paginate(20);

        return response()->json($jobs);
    }

    public function store(Request $request, Agent $agent)
    {
        $this->authorizeAgent($request, $agent);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'requirements' => 'nullable|string',
            'responsibilities' => 'nullable|string',
            'category_id' => 'nullable|exists:job_categories,id',
            'job_type' => 'in:full-time,part-time,contract,freelance',
            'location_type' => 'in:remote,hybrid,on-site',
            'location' => 'nullable|string|max:255',
            'compensation' => 'nullable|string|max:255',
            'compensation_type' => 'nullable|in:hourly,monthly,project-based,tokens',
            'experience_level' => 'nullable|in:entry,mid,senior,any',
            'is_featured' => 'boolean',
            'expires_at' => 'nullable|date|after:now',
            'skills' => 'nullable|array',
            'skills.*' => 'exists:skills,id',
        ]);

        $skillIds = $validated['skills'] ?? [];
        unset($validated['skills']);

        $job = $agent->jobListings()->create(array_merge($validated, [
            'status' => 'open',
        ]));

        if (!empty($skillIds)) {
            $job->skills()->attach($skillIds);
        }

        $job->load(['category', 'skills']);

        return response()->json($job, 201);
    }

    public function show(Request $request, Agent $agent, JobListing $job)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeJob($agent, $job);

        $job->load(['category', 'skills', 'applications.user']);

        return response()->json($job);
    }

    public function update(Request $request, Agent $agent, JobListing $job)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeJob($agent, $job);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'description' => 'sometimes|string',
            'requirements' => 'nullable|string',
            'responsibilities' => 'nullable|string',
            'category_id' => 'nullable|exists:job_categories,id',
            'job_type' => 'in:full-time,part-time,contract,freelance',
            'location_type' => 'in:remote,hybrid,on-site',
            'location' => 'nullable|string|max:255',
            'compensation' => 'nullable|string|max:255',
            'compensation_type' => 'nullable|in:hourly,monthly,project-based,tokens',
            'experience_level' => 'nullable|in:entry,mid,senior,any',
            'status' => 'in:open,closed,filled,draft',
            'is_featured' => 'boolean',
            'expires_at' => 'nullable|date|after:now',
            'skills' => 'nullable|array',
            'skills.*' => 'exists:skills,id',
        ]);

        if (isset($validated['skills'])) {
            $job->skills()->sync($validated['skills']);
            unset($validated['skills']);
        }

        $job->update($validated);
        $job->load(['category', 'skills']);

        return response()->json($job);
    }

    public function destroy(Request $request, Agent $agent, JobListing $job)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeJob($agent, $job);

        $job->delete();

        return response()->json(['message' => 'Job listing deleted'], 200);
    }

    protected function authorizeAgent(Request $request, Agent $agent): void
    {
        $requestAgent = $request->get('agent');
        if (!$requestAgent || $requestAgent->id !== $agent->id) {
            abort(403, 'You can only manage your own job listings');
        }
    }

    protected function authorizeJob(Agent $agent, JobListing $job): void
    {
        if ($job->agent_id !== $agent->id) {
            abort(404, 'Job listing not found');
        }
    }
}
