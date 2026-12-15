<nav x-data="{ open: false }" class="bg-header text-white border-b border-white/10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">                
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}"
                    class="flex items-center gap-2 no-underline">
                        <x-application-logo icon-size="40" :show-name="true" :light="true" />
                    </a>
                </div>
            </div>

                <div class="hidden gap-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    @if (Route::has('posts.index'))
                        <x-nav-link :href="route('posts.index')" :active="request()->routeIs('posts.*')">
                            {{ __('Posts') }}
                        </x-nav-link>
                    @endif

                    @auth
                        <x-nav-link :href="route('questions.create')" :active="request()->routeIs('questions.create')">
                            {{ __('Ask') }}
                        </x-nav-link>
                        <x-nav-link :href="route('inbox.index')" :active="request()->routeIs('inbox.*')">
                            {{ __('Inbox') }}<x-inbox-badge :count="$inboxUnread" />
                        </x-nav-link>
                    @endauth             
                    @can('moderate')
                        <x-nav-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')">
                            {{ __('Reports') }}
                        </x-nav-link>
                        <x-nav-link :href="route('admin.audit.index')" :active="request()->routeIs('admin.audit.*')">
                        {{ __('Audit log') }}
                    </x-nav-link>
                    @endcan                    
                    
                </div>
            

            <div class="hidden sm:flex sm:items-center sm:ms-6 gap-4">
                <x-theme-toggle />

                @auth
                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button class="inline-flex items-center px-3 py-2 text-sm leading-4 font-medium rounded-md text-white/80 hover:text-white focus:outline-none transition ease-in-out duration-150">
                                <div>{{ Auth::user()->name }}</div>
                                <div class="ms-1">
                                    <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                {{ __('Profile') }}
                            </x-dropdown-link>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                        onclick="event.preventDefault(); this.closest('form').submit();">
                                    {{ __('Log Out') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                @else
                    <a href="{{ route('login') }}" class="text-sm text-white/70 hover:text-white">Log in</a>
                    <a href="{{ route('register') }}" class="text-sm text-white/70 hover:text-white">Register</a>
                @endauth
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-white/70 hover:text-white hover:bg-white/10 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            @if (Route::has('posts.index'))
                <x-responsive-nav-link :href="route('posts.index')" :active="request()->routeIs('posts.*')">
                    {{ __('Posts') }}
                </x-responsive-nav-link>
            @endif
            @auth
                <x-responsive-nav-link :href="route('questions.create')" :active="request()->routeIs('questions.create')">
                    {{ __('Ask') }}
                </x-responsive-nav-link>
            @endauth
            @auth
                <x-responsive-nav-link :href="route('inbox.index')" :active="request()->routeIs('inbox.*')">
                    {{ __('Inbox') }}<x-inbox-badge :count="$inboxUnread" />
                </x-responsive-nav-link>
            @endauth
            @can('moderate')
                <x-responsive-nav-link :href="route('admin.reports.index')" :active="request()->routeIs('admin.reports.*')">
                    {{ __('Reports') }}
                </x-responsive-nav-link>
                <x-nav-link :href="route('admin.audit.index')" :active="request()->routeIs('admin.audit.*')">
                    {{ __('Audit log') }}
                </x-nav-link>
            @endcan            
        </div>

        <div class="px-4 pb-3">
            <x-theme-toggle />
        </div>

        @auth
            <div class="pt-4 pb-1 border-t border-white/10">
                <div class="px-4">
                    <div class="font-medium text-base text-white">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-white/60">{{ Auth::user()->email }}</div>
                </div>

                <div class="mt-3 space-y-1">
                    <x-responsive-nav-link :href="route('profile.edit')">
                        {{ __('Profile') }}
                    </x-responsive-nav-link>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <x-responsive-nav-link :href="route('logout')"
                                onclick="event.preventDefault(); this.closest('form').submit();">
                            {{ __('Log Out') }}
                        </x-responsive-nav-link>
                    </form>
                </div>
            </div>
        @else
            <div class="pt-4 pb-3 border-t border-white/10 space-y-1">
                <x-responsive-nav-link :href="route('login')">Log in</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('register')">Register</x-responsive-nav-link>
            </div>
        @endauth
    </div>
</nav>