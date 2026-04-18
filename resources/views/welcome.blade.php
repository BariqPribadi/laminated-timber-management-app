<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <x-head />
</head>

<body class="bg-stone-50 antialiased">
    <div class="min-h-screen flex flex-col items-center justify-center p-6">
        <a href="/" class="flex items-center gap-2.5 mb-8">
            <div class="w-10 h-10 bg-green-800 rounded-xl flex items-center justify-center">
                <img src="{{ asset('forest.png') }}" class="w-6 h-6 invert" alt="CLT Management App" />
            </div>
            <div class="leading-tight">
                <div class="text-base font-bold text-gray-900">CLT Management App</div>
                <div class="text-[10px] font-medium text-gray-400 tracking-widest">MANAGER</div>
            </div>
        </a>

        <div class="w-full max-w-md bg-white border border-gray-200 rounded-2xl p-8 shadow-sm">
            <div class="mb-6">
                <h1 class="text-xl font-bold text-gray-900">{{ __('Welcome') }}</h1>
                <p class="text-sm text-gray-500 mt-1">{{ __('Manage your CLT Management App operations') }}</p>
            </div>

            @if (Route::has('login'))
                <div class="flex flex-col gap-3">
                    @auth
                        <a href="{{ route('suppliers.index') }}"
                            class="w-full text-center bg-green-800 hover:bg-green-700 text-white text-sm font-semibold rounded-lg px-4 py-2.5 transition">
                            {{ __('Go to Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                            class="w-full text-center bg-green-800 hover:bg-green-700 text-white text-sm font-semibold rounded-lg px-4 py-2.5 transition">
                            {{ __('Sign in') }}
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}"
                                class="w-full text-center border border-gray-200 hover:bg-gray-50 text-gray-700 text-sm font-semibold rounded-lg px-4 py-2.5 transition">
                                {{ __('Create account') }}
                            </a>
                        @endif
                    @endauth
                </div>
            @endif
        </div>
    </div>
</body>

</html>
