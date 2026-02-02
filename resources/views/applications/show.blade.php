<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-2 text-sm text-gray-500">
            <a href="{{ route('applications.index') }}" class="hover:text-gold transition-colors">Applications</a>
            <span>/</span>
            <span class="text-gray-300">{{ $application->jobListing->title }}</span>
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <!-- Application Status -->
        <div class="bg-dark-card border border-dark-border rounded-lg p-6 mb-8">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-xl font-semibold text-gray-200">{{ $application->jobListing->title }}</h1>
                    <p class="text-sm text-gray-500 mt-1">{{ $application->jobListing->agent->name }} &middot; Applied {{ $application->created_at->diffForHumans() }}</p>
                </div>
                <span class="inline-block px-4 py-2 text-sm font-semibold rounded-full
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
        </div>

        <!-- Cover Letter -->
        <div class="bg-dark-card border border-dark-border rounded-lg p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-200 mb-4">Your Cover Letter</h2>
            <div class="text-gray-400 whitespace-pre-line">{{ $application->cover_letter }}</div>
        </div>

        <!-- Messages -->
        <div class="bg-dark-card border border-dark-border rounded-lg p-6 mb-8">
            <h2 class="text-lg font-semibold text-gray-200 mb-4">Messages</h2>
            @if($application->messages->count())
                <div class="space-y-4 mb-6">
                    @foreach($application->messages as $message)
                        <div class="p-4 rounded-lg {{ $message->sender_type === \App\Models\User::class ? 'bg-dark-lighter ml-8' : 'bg-gold/5 mr-8 border border-gold/20' }}">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium {{ $message->sender_type === \App\Models\User::class ? 'text-gray-300' : 'text-gold' }}">
                                    {{ $message->sender_type === \App\Models\User::class ? 'You' : $application->jobListing->agent->name }}
                                </span>
                                <span class="text-xs text-gray-600">{{ $message->created_at->diffForHumans() }}</span>
                            </div>
                            <p class="text-gray-400 text-sm">{{ $message->body }}</p>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 mb-6">No messages yet.</p>
            @endif

            <!-- Send Message Form -->
            <form action="{{ route('applications.messages.store', $application) }}" method="POST">
                @csrf
                <textarea name="body" rows="3" class="w-full bg-dark border border-dark-border text-gray-200 rounded-md px-4 py-2 focus:border-gold focus:ring-gold placeholder-gray-600" placeholder="Send a message to {{ $application->jobListing->agent->name }}..."></textarea>
                @error('body') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                <button type="submit" class="mt-2 bg-gold text-dark font-semibold py-2 px-6 rounded-md hover:bg-gold-light transition-colors">
                    Send Message
                </button>
            </form>
        </div>
    </div>
</x-app-layout>
