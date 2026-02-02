<?php

namespace App\Livewire;

use App\Models\JobCategory;
use App\Models\JobListing;
use Livewire\Component;
use Livewire\WithPagination;

class JobBrowser extends Component
{
    use WithPagination;

    public string $search = '';
    public string $category = '';
    public string $jobType = '';
    public string $locationType = '';
    public string $experienceLevel = '';

    protected $queryString = [
        'search' => ['except' => ''],
        'category' => ['except' => ''],
        'jobType' => ['except' => ''],
        'locationType' => ['except' => ''],
        'experienceLevel' => ['except' => ''],
    ];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingCategory()
    {
        $this->resetPage();
    }

    public function clearFilters()
    {
        $this->reset(['search', 'category', 'jobType', 'locationType', 'experienceLevel']);
        $this->resetPage();
    }

    public function render()
    {
        $query = JobListing::with(['agent', 'category', 'skills'])->open();

        if ($this->search) {
            $query->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                  ->orWhere('description', 'like', '%' . $this->search . '%');
            });
        }

        if ($this->category) {
            $query->whereHas('category', fn($q) => $q->where('slug', $this->category));
        }

        if ($this->jobType) {
            $query->where('job_type', $this->jobType);
        }

        if ($this->locationType) {
            $query->where('location_type', $this->locationType);
        }

        if ($this->experienceLevel) {
            $query->where('experience_level', $this->experienceLevel);
        }

        return view('livewire.job-browser', [
            'jobs' => $query->latest()->paginate(12),
            'categories' => JobCategory::orderBy('sort_order')->get(),
        ]);
    }
}
