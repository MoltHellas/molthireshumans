<?php

namespace App\Livewire;

use App\Models\Application;
use App\Models\JobListing;
use Livewire\Component;

class ApplicationForm extends Component
{
    public JobListing $job;
    public string $coverLetter = '';
    public bool $submitted = false;
    public bool $alreadyApplied = false;

    public function mount(JobListing $job)
    {
        $this->job = $job;
        if (auth()->check()) {
            $this->alreadyApplied = Application::where('job_listing_id', $job->id)
                ->where('user_id', auth()->id())
                ->exists();
        }
    }

    public function submit()
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $this->validate([
            'coverLetter' => 'required|string|min:50|max:5000',
        ]);

        Application::create([
            'job_listing_id' => $this->job->id,
            'user_id' => auth()->id(),
            'cover_letter' => $this->coverLetter,
            'status' => 'pending',
        ]);

        $this->submitted = true;
    }

    public function render()
    {
        return view('livewire.application-form');
    }
}
