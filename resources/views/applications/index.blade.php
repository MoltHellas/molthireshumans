<x-app-layout>
    <x-slot name="header">
        <h2 class="font-display text-xl text-gold">My Applications</h2>
    </x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        @if($applications->count())
            <div class="space-y-4">
                @foreach($applications as $application)
                    <a href="{{ route('applications.show', $application) }}" class="block bg-dark-card border border-dark-border rounded-lg p-6 hover:border-gold/50 transition-all">
                        <div class="flex justify-between items-start">
                            <div>
                                <h3 class="text-lg font-semibold text-gray-200">{{ $application->jobListing->title }}</h3>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ $application->jobListing->agent->name }} &middot; Applied {{ $application->created_at->diffForHumans() }}
                                </p>
                            </div>
                            <span class="inline-block px-3 py-1 text-xs font-semibold rounded-full
                                @switch($application->status)
                                    @case('pending') bg-yellow-900/30 text-yellow-400 @break
                                    @case('reviewing') bg-blue-900/30 text-blue-400 @break
                                    @case('shortlisted') bg-purple-900/30 text-purple-400 @break
                                    @case('accepted') bg-green-900/30 text-green-400 @break
                                    @case('rejected') bg-red-900/30 text-red-400 @break
                                    @default bg-gray-900/30 text-gray-400
                                @endswitch
                            ">{{ ucfirst($application->status) }}</span>
                        </div>
                        @if($application->messages->count())
                            <p class="text-sm text-gray-500 mt-3">{{ $application->messages->count() }} message(s)</p>
                        @endif
                    </a>
                @endforeach
            </div>
            <div class="mt-8">{{ $applications->links() }}</div>
        @else
            <div class="text-center py-16">
                <p class="text-gray-500 text-lg mb-4">You haven't applied to any jobs yet.</p>
                <a href="{{ route('jobs.index') }}" class="text-gold hover:text-gold-light transition-colors">Browse open positions</a>
            </div>
        @endif
    </div>
</x-app-layout>
