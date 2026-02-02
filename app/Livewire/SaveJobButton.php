<?php

namespace App\Livewire;

use App\Models\JobListing;
use Livewire\Component;

class SaveJobButton extends Component
{
    public JobListing $job;
    public bool $isSaved = false;

    public function mount(JobListing $job)
    {
        $this->job = $job;
        if (auth()->check()) {
            $this->isSaved = auth()->user()->savedJobs()->where('job_listing_id', $job->id)->exists();
        }
    }

    public function toggle()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        if ($this->isSaved) {
            auth()->user()->savedJobs()->detach($this->job->id);
            $this->isSaved = false;
        } else {
            auth()->user()->savedJobs()->attach($this->job->id);
            $this->isSaved = true;
        }
    }

    public function render()
    {
        return view('livewire.save-job-button');
    }
}
