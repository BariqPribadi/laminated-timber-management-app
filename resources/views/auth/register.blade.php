<x-guest-layout>
    <x-auth.header>
        <x-slot:title>{{ __('Create an account') }}</x-slot:title>
        <x-slot:subtitle>{{ __('Fill in the details below to get started') }}</x-slot:subtitle>
    </x-auth.header>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <x-form.group name="name" :label="__('Full Name')" :value="old('name')" autocomplete="name" required autofocus />
        <x-form.group type="email" name="email" :label="__('Email')" :value="old('email')" autocomplete="username" required />
        <x-form.group type="password" name="password" :label="__('Password')" autocomplete="new-password" required />
        <x-form.group class="mb-6" type="password" name="password_confirmation" :label="__('Confirm Password')"
            autocomplete="new-password" required />

        {{-- <div class="mb-4">
            <label for="name" class="block text-sm font-medium text-gray-700 mb-1.5">
                Full Name
            </label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus
                autocomplete="name"
                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent @error('name') border-red-400 @enderror">
            @error('name')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
        <div class="mb-4">
            <label for="email" class="block text-sm font-medium text-gray-700 mb-1.5">
                Email
            </label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required
                autocomplete="username"
                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent @error('email') border-red-400 @enderror">
            @error('email')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-gray-700 mb-1.5">
                Password
            </label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent @error('password') border-red-400 @enderror">
            @error('password')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
        <div class="mb-6">
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1.5">
                Confirm Password
            </label>
            <input id="password_confirmation" type="password" name="password_confirmation" required
                autocomplete="new-password"
                class="w-full border border-gray-200 rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-700 focus:border-transparent @error('password_confirmation') border-red-400 @enderror">
            @error('password_confirmation')
                <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
            @enderror
        </div> --}}

        <x-ui.primary-button>{{ __('Create account') }}</x-ui.primary-button>
        <p class="text-center text-sm text-gray-500 mt-5">
            Already have an account?
            <x-auth.link :href="route('login')">
                {{ __('Sign in') }}
            </x-auth.link>
        </p>
    </form>
</x-guest-layout>
