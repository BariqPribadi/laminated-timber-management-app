<x-guest-layout>
    <x-auth.header>
        <x-slot:title>{{ __('Welcome back') }}</x-slot:title>
        <x-slot:subtitle>{{ __('Sign in to your account') }}</x-slot:subtitle>
    </x-auth.header>

    @if (session('status'))
        <div class="mb-4 text-sm text-green-700 bg-green-50 border border-green-200 rounded-lg px-4 py-3">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-form.group type="email" name="email" :label="__('Email')" :value="old('email')" autocomplete="username" required
            autofocus />
        <x-form.group type="password" name="password" :label="__('Password')" autocomplete="current-password" required />

        {{-- <div class="mb-4">
            <x-form.input-label for="email" class="mb-1.5" :value="__('Email')" />
            <x-form.input-text id="email" type="email" name="email" :value="old('email')" required autofocus
                autocomplete="username" />
            @error('email')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
        <div class="mb-4">
            <x-form.input-label for="password" class="mb-1.5" :value="__('Password')" />
            <x-form.input-text id="password" type="password" name="password" required autocomplete="current-password" />
            @error('password')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div> --}}

        <div class="flex items-center justify-between mb-6">
            <label for="remember_me" class="flex items-center gap-2 cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember"
                    class="w-4 h-4 rounded border-gray-300 text-green-700 focus:ring-green-700">
                <span class="text-sm text-gray-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <x-auth.link :href="route('password.request')" class="text-sm">
                    {{ __('Forgot password?') }}
                </x-auth.link>
            @endif
        </div>

        <x-ui.primary-button>{{ __('Sign in') }}</x-ui.primary-button>
        <p class="text-center text-sm text-gray-500 mt-5">
            Don't have an account?
            <x-auth.link :href="route('register')">
                {{ __('Create one') }}
            </x-auth.link>
        </p>
    </form>
</x-guest-layout>
