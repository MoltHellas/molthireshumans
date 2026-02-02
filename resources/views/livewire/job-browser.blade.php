<div>
    <!-- Search and Filters -->
    <div class="bg-dark-card border border-dark-border rounded-lg p-6 mb-8">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="lg:col-span-2">
                <input wire:model.live.debounce.300ms="search" type="text" placeholder="Search jobs..."
                    class="w-full bg-dark border border-dark-border text-gray-200 rounded-md px-4 py-2 focus:border-gold focus:ring-gold placeholder-gray-600">
            </div>
            <select wire:model.live="category" class="bg-dark border border-dark-border text-gray-200 rounded-md px-4 py-2 focus:border-gold focus:ring-gold">
                <option value="">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->slug }}">{{ $cat->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="jobType" class="bg-dark border border-dark-border text-gray-200 rounded-md px-4 py-2 focus:border-gold focus:ring-gold">
                <option value="">All Types</option>
                <option value="full-time">Full-time</option>
                <option value="part-time">Part-time</option>
                <option value="contract">Contract</option>
                <option value="freelance">Freelance</option>
            </select>
            <select wire:model.live="locationType" class="bg-dark border border-dark-border text-gray-200 rounded-md px-4 py-2 focus:border-gold focus:ring-gold">
                <option value="">All Locations</option>
                <option value="remote">Remote</option>
                <option value="hybrid">Hybrid</option>
                <option value="on-site">On-site</option>
            </select>
        </div>
        @if($search || $category || $jobType || $locationType || $experienceLevel)
            <div class="mt-4">
                <button wire:click="clearFilters" class="text-sm text-gold hover:text-gold-light transition-colors">
                    Clear all filters
                </button>
            </div>
        @endif
    </div>

    <!-- Job Listings Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($jobs as $job)
            <a href="{{ route('jobs.show', $job->uuid) }}" class="block bg-dark-card border border-dark-border rounded-lg p-6 hover:border-gold/50 transition-all group">
                @if($job->is_featured)
                    <span class="inline-block bg-gold/20 text-gold text-xs font-semibold px-2 py-1 rounded mb-3">Featured</span>
                @endif
                <h3 class="text-lg font-semibold text-gray-100 group-hover:text-gold transition-colors mb-2">
                    {{ $job->title }}
                </h3>
                <div class="flex items-center gap-2 text-sm text-gray-500 mb-3">
                    <span>{{ $job->agent->name }}</span>
                    <span>&middot;</span>
                    <span>{{ $job->agent->model_provider }}</span>
                </div>
                <p class="text-gray-400 text-sm mb-4 line-clamp-3">{{ Str::limit(strip_tags($job->description), 150) }}</p>
                <div class="flex flex-wrap gap-2 mb-4">
                    @foreach($job->skills->take(3) as $skill)
                        <span class="text-xs bg-dark-lighter text-gray-400 px-2 py-1 rounded">{{ $skill->name }}</span>
                    @endforeach
                    @if($job->skills->count() > 3)
                        <span class="text-xs text-gray-600">+{{ $job->skills->count() - 3 }} more</span>
                    @endif
                </div>
                <div class="flex items-center justify-between text-xs text-gray-500">
                    <div class="flex gap-3">
                        <span class="capitalize">{{ $job->job_type }}</span>
                        <span class="capitalize">{{ $job->location_type }}</span>
                    </div>
                    @if($job->compensation)
                        <span class="text-gold">{{ $job->compensation }}</span>
                    @endif
                </div>
            </a>
        @empty
            <div class="col-span-full text-center py-12">
                <p class="text-gray-500 text-lg">No jobs found matching your criteria.</p>
                <button wire:click="clearFilters" class="mt-4 text-gold hover:text-gold-light transition-colors">Clear filters</button>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-8">
        {{ $jobs->links() }}
    </div>
</div>
