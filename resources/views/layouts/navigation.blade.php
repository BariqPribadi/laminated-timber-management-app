<nav class="bg-white border-b border-gray-100 sticky top-0 z-50">
    <div class="max-w-screen-xl mx-auto px-6">
        <div class="flex items-center justify-between h-16">
            <div class="flex items-center">
                <a href="{{ route('suppliers.index') }}" class="flex items-center gap-2.5 mr-8">
                    <div class="w-9 h-9 bg-green-800 rounded-lg flex items-center justify-center">
                        <img src="{{ asset('forest.png') }}" alt="CLT Management App" class="w-5 h-5 invert" />
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-bold text-gray-900">CLT Management App</div>
                        <div class="text-[10px] font-medium text-gray-400 tracking-widest">MANAGER</div>
                    </div>
                </a>
                <div class="flex items-center">
                    <x-navigation.link :href="route('suppliers.index')" :active="request()->routeIs('suppliers*')">{{ __('Suppliers') }}</x-navigation.link>
                    <x-navigation.link :href="route('layups.index')" :active="request()->routeIs('layups*')">{{ __('Layups') }}</x-navigation.link>
                    <x-navigation.link :href="route('layers.index')" :active="request()->routeIs('layers*')">{{ __('Layers') }}</x-navigation.link>
                    {{-- <a href="{{ route('suppliers.index') }}"
                        class="px-4 h-16 flex items-center text-sm font-medium border-b-2 transition-colors
                            {{ request()->routeIs('suppliers*') ? 'border-green-800 text-green-800' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300' }}">
                        Suppliers
                    </a> --}}
                </div>
            </div>
            <div class="flex items-center gap-3" x-data="{ confirmLogout: false }">
                <button
                    class="relative w-9 h-9 flex items-center justify-center text-gray-500 hover:text-gray-700 hover:bg-gray-100 rounded-lg transition-colors">
                    <x-heroicon-o-bell class="w-5 h-5" />
                    <span class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full ring-2 ring-white"></span>
                </button>
                <div class="w-px h-6 bg-gray-200"></div>
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 bg-gray-100 rounded-full flex items-center justify-center ring-1 ring-gray-200">
                        <x-heroicon-o-user class="w-5 h-5 text-gray-500" />
                    </div>
                    <div class="leading-tight">
                        <div class="text-sm font-semibold text-gray-900">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-gray-400">Engineering Lead</div>
                    </div>
                </div>
                <div class="w-px h-6 bg-gray-200"></div>
                <button @click="confirmLogout = true"
                    class="w-9 h-9 flex items-center justify-center text-gray-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors"
                    title="Sign out">
                    <x-heroicon-o-arrow-right-on-rectangle class="w-5 h-5" />
                </button>

                <div x-show="confirmLogout" x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150 pointer-events-none"
                    x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display: none;">
                    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" @click="confirmLogout = false">
                    </div>
                    <div x-show="confirmLogout" x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="relative bg-white rounded-2xl shadow-xl p-6 w-full max-w-sm">
                        <div class="w-12 h-12 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-4">
                            <x-heroicon-o-arrow-right-on-rectangle class="w-6 h-6 text-red-600" />
                        </div>
                        <h3 class="text-base font-semibold text-gray-900 text-center">Sign out?</h3>
                        <p class="text-sm text-gray-500 text-center mt-1">
                            You will be redirected to the login page.
                        </p>
                        <div class="flex gap-3 mt-6">
                            <button @click="confirmLogout = false"
                                class="flex-1 px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-colors">
                                Cancel
                            </button>
                            <form method="POST" action="{{ route('logout') }}" class="flex-1">
                                @csrf
                                <button type="submit"
                                    class="w-full px-4 py-2.5 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg transition-colors">
                                    Yes, sign out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</nav>
