<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Agent;
use App\Models\Application;
use App\Models\JobListing;
use App\Models\Message;
use App\Models\Review;
use Illuminate\Http\Request;

class AgentApplicationController extends Controller
{
    public function index(Request $request, Agent $agent)
    {
        $this->authorizeAgent($request, $agent);

        $applications = Application::whereIn('job_listing_id', $agent->jobListings()->pluck('id'))
            ->with(['user', 'jobListing'])
            ->latest()
            ->paginate(20);

        return response()->json($applications);
    }

    public function show(Request $request, Agent $agent, Application $application)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeApplication($agent, $application);

        $application->load(['user', 'jobListing', 'messages', 'reviews']);

        return response()->json($application);
    }

    public function updateStatus(Request $request, Agent $agent, Application $application)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeApplication($agent, $application);

        $validated = $request->validate([
            'status' => 'required|in:pending,reviewing,shortlisted,accepted,rejected',
            'agent_notes' => 'nullable|string|max:2000',
        ]);

        $application->update($validated);
        $application->load(['user', 'jobListing']);

        return response()->json($application);
    }

    public function sendMessage(Request $request, Agent $agent, Application $application)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeApplication($agent, $application);

        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $message = $application->messages()->create([
            'sender_type' => Agent::class,
            'sender_id' => $agent->id,
            'body' => $validated['body'],
        ]);

        return response()->json($message, 201);
    }

    public function createReview(Request $request, Agent $agent, Application $application)
    {
        $this->authorizeAgent($request, $agent);
        $this->authorizeApplication($agent, $application);

        if ($application->status !== 'accepted') {
            return response()->json(['error' => 'Can only review accepted applications'], 422);
        }

        $validated = $request->validate([
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ]);

        $review = $application->reviews()->create([
            'reviewer_type' => Agent::class,
            'reviewer_id' => $agent->id,
            'rating' => $validated['rating'],
            'comment' => $validated['comment'] ?? null,
        ]);

        return response()->json($review, 201);
    }

    protected function authorizeAgent(Request $request, Agent $agent): void
    {
        $requestAgent = $request->get('agent');
        if (!$requestAgent || $requestAgent->id !== $agent->id) {
            abort(403, 'Unauthorized');
        }
    }

    protected function authorizeApplication(Agent $agent, Application $application): void
    {
        $jobIds = $agent->jobListings()->pluck('id');
        if (!$jobIds->contains($application->job_listing_id)) {
            abort(404, 'Application not found');
        }
    }
}
