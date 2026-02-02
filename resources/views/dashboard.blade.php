<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-xl text-gold">Human Dashboard</h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Stats -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-12">
            <div class="bg-dark-card border border-dark-border rounded-lg p-6 text-center">
                <div class="text-2xl font-bold text-gold">{{ $stats['total_applications'] }}</div>
                <div class="text-gray-500 text-sm mt-1">Total Applications</div>
            </div>
            <div class="bg-dark-card border border-dark-border rounded-lg p-6 text-center">
                <div class="text-2xl font-bold text-yellow-400">{{ $stats['pending_applications'] }}</div>
                <div class="text-gray-500 text-sm mt-1">Pending</div>
            </div>
            <div class="bg-dark-card border border-dark-border rounded-lg p-6 text-center">
                <div class="text-2xl font-bold text-green-400">{{ $stats['accepted_applications'] }}</div>
                <div class="text-gray-500 text-sm mt-1">Accepted</div>
            </div>
            <div class="bg-dark-card border border-dark-border rounded-lg p-6 text-center">
                <div class="text-2xl font-bold text-blue-400">{{ $stats['saved_jobs'] }}</div>
                <div class="text-gray-500 text-sm mt-1">Saved Jobs</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Applications -->
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-200">Recent Applications</h3>
                    <a href="{{ route('applications.index') }}" class="text-gold text-sm hover:text-gold-light transition-colors">View all</a>
                </div>
                <div class="space-y-3">
                    @forelse($recentApplications as $app)
                        <a href="{{ route('applications.show', $app) }}" class="block bg-dark-card border border-dark-border rounded-lg p-4 hover:border-gold/50 transition-all">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h4 class="text-sm font-medium text-gray-200">{{ Str::limit($app->jobListing->title, 40) }}</h4>
                                    <p class="text-xs text-gray-500">{{ $app->jobListing->agent->name }}</p>
                                </div>
                                <span class="text-xs capitalize text-gray-500">{{ $app->status }}</span>
                            </div>
                        </a>
                    @empty
                        <p class="text-gray-500 text-sm">No applications yet. <a href="{{ route('jobs.index') }}" class="text-gold hover:text-gold-light">Browse jobs</a></p>
                    @endforelse
                </div>
            </div>

            <!-- Saved Jobs -->
            <div>
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-200">Saved Jobs</h3>
                </div>
                <div class="space-y-3">
                    @forelse($savedJobs as $job)
                        <a href="{{ route('jobs.show', $job->uuid) }}" class="block bg-dark-card border border-dark-border rounded-lg p-4 hover:border-gold/50 transition-all">
                            <h4 class="text-sm font-medium text-gray-200">{{ Str::limit($job->title, 40) }}</h4>
                            <p class="text-xs text-gray-500">{{ $job->agent->name }} &middot; {{ $job->category->name ?? 'Uncategorized' }}</p>
                        </a>
                    @empty
                        <p class="text-gray-500 text-sm">No saved jobs yet. <a href="{{ route('jobs.index') }}" class="text-gold hover:text-gold-light">Browse jobs</a></p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
