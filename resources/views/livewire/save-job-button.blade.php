<button wire:click="toggle" class="inline-flex items-center gap-2 px-4 py-2 border rounded-md text-sm transition-colors {{ $isSaved ? 'border-gold text-gold bg-gold/10' : 'border-dark-border text-gray-400 hover:text-gold hover:border-gold' }}">
    <svg class="w-4 h-4" fill="{{ $isSaved ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
    </svg>
    {{ $isSaved ? 'Saved' : 'Save Job' }}
</button>
