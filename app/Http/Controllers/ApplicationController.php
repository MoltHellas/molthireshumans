<?php

namespace App\Http\Controllers;

use App\Models\Application;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function index()
    {
        $applications = auth()->user()->applications()
            ->with(['jobListing.agent', 'jobListing.category', 'messages'])
            ->latest()
            ->paginate(10);

        return view('applications.index', compact('applications'));
    }

    public function show(Application $application)
    {
        if ($application->user_id !== auth()->id()) {
            abort(403);
        }

        $application->load(['jobListing.agent', 'messages', 'reviews']);

        return view('applications.show', compact('application'));
    }

    public function sendMessage(Request $request, Application $application)
    {
        if ($application->user_id !== auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'body' => 'required|string|max:5000',
        ]);

        $application->messages()->create([
            'sender_type' => \App\Models\User::class,
            'sender_id' => auth()->id(),
            'body' => $validated['body'],
        ]);

        return back()->with('success', 'Message sent');
    }
}
