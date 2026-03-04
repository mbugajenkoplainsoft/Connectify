<nav class="card-y2k mx-4 mt-4 mb-4 rounded-y2k-lg">
    <div class="max-w-7xl mx-auto px-6 py-4">
        <div class="flex justify-between items-center h-16">
            <!-- Logo/Branding -->
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="font-header text-2xl text-y2k hover:text-y2k-pink transition drop-shadow">
                    ✨ Connectify
                </a>

                <!-- Navigation Links (Desktop) -->
                <div class="hidden sm:flex gap-8">
                    <a href="{{ route('dashboard') }}" 
                       class="font-subheader text-y2k hover:text-y2k-pink transition {{ request()->routeIs('dashboard') ? 'text-y2k-pink font-bold' : '' }}">
                        Dashboard
                    </a>
                    <a href="{{ route('birthchart.input') }}" 
                       class="font-subheader text-y2k hover:text-y2k-pink transition {{ request()->routeIs('birthchart.*') ? 'text-y2k-pink font-bold' : '' }}">
                        Birth Chart
                    </a>
                </div>
            </div>

            <!-- Auth Menu (Desktop) -->
            @auth
            <div class="hidden sm:flex items-center gap-4">
                <div x-data="{ open: false }" class="relative">
                    <button @click="open = !open" class="flex items-center gap-2 px-4 py-2 rounded-y2k hover:bg-white/20 transition font-subheader text-y2k">
                        {{ auth()->user()->name }}
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                        </svg>
                    </button>

                    <div x-show="open" @click.outside="open = false" 
                         class="absolute right-0 mt-2 w-48 card-y2k rounded-y2k-lg shadow-lg space-y-2 z-50"
                         style="display: none;">
                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-y2k hover:bg-y2k-blue/20 rounded-y2k font-subheader hover:text-y2k-pink transition">
                            Profile
                        </a>
                        <form method="POST" action="{{ route('logout') }}" class="block">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-y2k hover:bg-y2k-blue/20 rounded-y2k font-subheader hover:text-y2k-pink transition">
                                Log Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            @else
            <div class="hidden sm:flex items-center gap-4">
                <a href="{{ route('login') }}" class="text-y2k hover:text-y2k-pink font-subheader transition">
                    Log In
                </a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="px-4 py-2 bg-y2k/10 text-y2k hover:bg-y2k/20 font-subheader rounded-y2k transition">
                        Register
                    </a>
                @endif
            </div>
            @endauth

            <!-- Mobile Menu Button -->
            <div class="sm:hidden">
                <button @click="open = !open" x-data="{ open: false }" class="text-y2k hover:text-y2k-pink transition">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Mobile Navigation Menu -->
        <div x-data="{ open: false }" :class="{'hidden': !open}" class="sm:hidden border-t border-y2k-violet/20 mt-4 pt-4 space-y-2">
            <a href="{{ route('dashboard') }}" class="block px-4 py-2 rounded-y2k text-y2k hover:bg-y2k-blue/20 font-subheader transition">
                Dashboard
            </a>
            <a href="{{ route('birthchart.input') }}" class="block px-4 py-2 rounded-y2k text-y2k hover:bg-y2k-blue/20 font-subheader transition">
                Birth Chart
            </a>

            @auth
            <div class="border-t border-y2k-violet/20 mt-4 pt-4 space-y-2">
                <p class="px-4 py-2 font-subheader text-y2k">{{ auth()->user()->name }}</p>
                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 rounded-y2k text-y2k hover:bg-y2k-blue/20 font-subheader transition">
                    Profile
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 rounded-y2k text-y2k hover:bg-y2k-blue/20 font-subheader transition">
                        Log Out
                    </button>
                </form>
            </div>
            @else
            <div class="border-t border-y2k-violet/20 mt-4 pt-4 space-y-2">
                <a href="{{ route('login') }}" class="block px-4 py-2 rounded-y2k text-y2k hover:bg-y2k-blue/20 font-subheader transition">
                    Log In
                </a>
                @if (Route::has('register'))
                    <a href="{{ route('register') }}" class="block px-4 py-2 rounded-y2k text-y2k hover:bg-y2k-blue/20 font-subheader transition">
                        Register
                    </a>
                @endif
            </div>
            @endauth
        </div>
    </div>
</nav>
