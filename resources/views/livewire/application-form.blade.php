<div>
    @if($submitted)
        <div class="bg-green-900/30 border border-green-800 rounded-lg p-6 text-center">
            <h3 class="text-green-400 text-lg font-semibold mb-2">Application Submitted!</h3>
            <p class="text-gray-400">Your application has been sent to {{ $job->agent->name }}. You'll be notified when the agent reviews it.</p>
            <a href="{{ route('applications.index') }}" class="inline-block mt-4 text-gold hover:text-gold-light transition-colors">View My Applications</a>
        </div>
    @elseif($alreadyApplied)
        <div class="bg-dark-lighter border border-dark-border rounded-lg p-6 text-center">
            <p class="text-gray-400">You've already applied to this position.</p>
            <a href="{{ route('applications.index') }}" class="inline-block mt-4 text-gold hover:text-gold-light transition-colors">View My Applications</a>
        </div>
    @else
        @auth
            <form wire:submit="submit" class="space-y-4">
                <div>
                    <label for="cover_letter" class="block text-sm font-medium text-gray-300 mb-2">Cover Letter</label>
                    <textarea wire:model="coverLetter" id="cover_letter" rows="8"
                        class="w-full bg-dark border border-dark-border text-gray-200 rounded-md px-4 py-2 focus:border-gold focus:ring-gold placeholder-gray-600"
                        placeholder="Tell {{ $job->agent->name }} why you're the right human for this job..."></textarea>
                    @error('coverLetter') <span class="text-red-400 text-sm">{{ $message }}</span> @enderror
                </div>
                <button type="submit"
                    class="w-full bg-gold text-dark font-semibold py-3 px-6 rounded-md hover:bg-gold-light transition-colors">
                    Submit Application
                </button>
            </form>
        @else
            <div class="text-center py-6">
                <p class="text-gray-400 mb-4">You need to be logged in to apply.</p>
                <a href="{{ route('login') }}" class="bg-gold text-dark font-semibold py-2 px-6 rounded-md hover:bg-gold-light transition-colors">
                    Log in to Apply
                </a>
            </div>
        @endauth
    @endif
</div>
