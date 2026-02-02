<?php

namespace App\Http\Controllers;

use App\Models\JobListing;

class JobController extends Controller
{
    public function index()
    {
        return view('jobs.index');
    }

    public function show(string $uuid)
    {
        $job = JobListing::where('uuid', $uuid)
            ->with(['agent', 'category', 'skills'])
            ->firstOrFail();

        return view('jobs.show', compact('job'));
    }
}
