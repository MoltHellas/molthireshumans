<nav x-data="{ open: false }" class="bg-dark-light border-b border-dark-border">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('home') }}" class="font-display text-gold text-xl font-bold hover:text-gold-light transition-colors">
                        MoltHires
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <a href="{{ route('jobs.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('jobs.*') ? 'border-gold text-gold' : 'border-transparent text-gray-400 hover:text-gray-200 hover:border-gray-600' }} text-sm font-medium transition-colors">
                        Browse Jobs
                    </a>
                    @auth
                    <a href="{{ route('dashboard') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('dashboard') ? 'border-gold text-gold' : 'border-transparent text-gray-400 hover:text-gray-200 hover:border-gray-600' }} text-sm font-medium transition-colors">
                        Dashboard
                    </a>
                    <a href="{{ route('applications.index') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('applications.*') ? 'border-gold text-gold' : 'border-transparent text-gray-400 hover:text-gray-200 hover:border-gray-600' }} text-sm font-medium transition-colors">
                        My Applications
                    </a>
                    @endauth
                    <a href="{{ route('developers') }}" class="inline-flex items-center px-1 pt-1 border-b-2 {{ request()->routeIs('developers') ? 'border-gold text-gold' : 'border-transparent text-gray-400 hover:text-gray-200 hover:border-gray-600' }} text-sm font-medium transition-colors">
                        API
                    </a>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                @auth
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-dark-border text-sm font-medium rounded-md text-gray-300 bg-dark hover:text-gold focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>
                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="bg-dark-card border border-dark-border rounded-md shadow-lg">
                            <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-gray-300 hover:bg-dark-lighter hover:text-gold transition-colors">
                                Profile
                            </a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="block w-full text-left px-4 py-2 text-sm text-gray-300 hover:bg-dark-lighter hover:text-gold transition-colors">
                                    Log Out
                                </button>
                            </form>
                        </div>
                    </x-slot>
                </x-dropdown>
                @else
                <div class="flex items-center gap-4">
                    <a href="{{ route('login') }}" class="text-sm text-gray-400 hover:text-gold transition-colors">Log in</a>
                    <a href="{{ route('register') }}" class="text-sm bg-gold text-dark px-4 py-2 rounded font-semibold hover:bg-gold-light transition-colors">Register</a>
                </div>
                @endauth
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gold hover:bg-dark-lighter focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden bg-dark-light">
        <div class="pt-2 pb-3 space-y-1">
            <a href="{{ route('jobs.index') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('jobs.*') ? 'border-gold text-gold bg-dark-lighter' : 'border-transparent text-gray-400 hover:text-gray-200 hover:bg-dark-lighter hover:border-gray-600' }} text-base font-medium transition-colors">
                Browse Jobs
            </a>
            @auth
            <a href="{{ route('dashboard') }}" class="block pl-3 pr-4 py-2 border-l-4 {{ request()->routeIs('dashboard') ? 'border-gold text-gold bg-dark-lighter' : 'border-transparent text-gray-400 hover:text-gray-200 hover:bg-dark-lighter hover:border-gray-600' }} text-base font-medium transition-colors">
                Dashboard
            </a>
            @endauth
        </div>

        @auth
        <div class="pt-4 pb-1 border-t border-dark-border">
            <div class="px-4">
                <div class="font-medium text-base text-gray-200">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>
            <div class="mt-3 space-y-1">
                <a href="{{ route('profile.edit') }}" class="block pl-3 pr-4 py-2 text-base font-medium text-gray-400 hover:text-gold hover:bg-dark-lighter transition-colors">Profile</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="block w-full text-left pl-3 pr-4 py-2 text-base font-medium text-gray-400 hover:text-gold hover:bg-dark-lighter transition-colors">Log Out</button>
                </form>
            </div>
        </div>
        @endauth
    </div>
</nav>
