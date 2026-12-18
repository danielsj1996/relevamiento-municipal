<nav x-data="{ open: false }" class="bg-white border-b border-gray-100">
    @php($unreadNotificationsCount = Auth::user()->unreadNotifications()->count())
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ Auth::user()->isSuperadmin() ? route('superadmin.tenants.index') : route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-gray-800" />
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    @if(Auth::user()->isSuperadmin())
                        <x-nav-link :href="route('superadmin.tenants.index')" :active="request()->routeIs('superadmin.*')">
                            Organizaciones
                        </x-nav-link>
                    @else
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            Panel
                        </x-nav-link>
                        @unless(Auth::user()->hasRole(\App\Models\User::ROLE_CONSULTA))
                            <x-nav-link :href="route('admin.participaciones.index')" :active="request()->routeIs('admin.participaciones.*')">
                                Participaciones
                            </x-nav-link>
                        @endunless
                        <x-nav-link :href="route('admin.mapa')" :active="request()->routeIs('admin.mapa')">
                            Mapa territorial
                        </x-nav-link>
                        <x-nav-link :href="route('admin.notificaciones.index')" :active="request()->routeIs('admin.notificaciones.*')">
                            Notificaciones
                            @if($unreadNotificationsCount)
                                <span class="ms-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">{{ $unreadNotificationsCount }}</span>
                            @endif
                        </x-nav-link>
                        @if(Auth::user()->hasRole(\App\Models\User::ROLE_ADMINISTRADOR))
                            <x-nav-link :href="route('admin.catalogos.index')" :active="request()->routeIs('admin.catalogos.*')">
                                Catálogos
                            </x-nav-link>
                            <x-nav-link :href="route('admin.usuarios.index')" :active="request()->routeIs('admin.usuarios.*')">
                                Usuarios
                            </x-nav-link>
                            <x-nav-link :href="route('admin.apariencia.edit')" :active="request()->routeIs('admin.apariencia.*')">
                                Apariencia
                            </x-nav-link>
                        @endif
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 bg-white hover:text-gray-700 focus:outline-none transition ease-in-out duration-150">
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
                            Perfil
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                Cerrar sesión
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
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
            @if(Auth::user()->isSuperadmin())
                <x-responsive-nav-link :href="route('superadmin.tenants.index')" :active="request()->routeIs('superadmin.*')">
                    Organizaciones
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    Panel
                </x-responsive-nav-link>
                @unless(Auth::user()->hasRole(\App\Models\User::ROLE_CONSULTA))
                    <x-responsive-nav-link :href="route('admin.participaciones.index')" :active="request()->routeIs('admin.participaciones.*')">
                        Participaciones
                    </x-responsive-nav-link>
                @endunless
                <x-responsive-nav-link :href="route('admin.mapa')" :active="request()->routeIs('admin.mapa')">
                    Mapa territorial
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('admin.notificaciones.index')" :active="request()->routeIs('admin.notificaciones.*')">
                    Notificaciones
                    @if($unreadNotificationsCount)
                        <span class="ms-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">{{ $unreadNotificationsCount }}</span>
                    @endif
                </x-responsive-nav-link>
                @if(Auth::user()->hasRole(\App\Models\User::ROLE_ADMINISTRADOR))
                    <x-responsive-nav-link :href="route('admin.catalogos.index')" :active="request()->routeIs('admin.catalogos.*')">
                        Catálogos
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.usuarios.index')" :active="request()->routeIs('admin.usuarios.*')">
                        Usuarios
                    </x-responsive-nav-link>
                    <x-responsive-nav-link :href="route('admin.apariencia.edit')" :active="request()->routeIs('admin.apariencia.*')">
                        Apariencia
                    </x-responsive-nav-link>
                @endif
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Perfil
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        Cerrar sesión
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
