<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <x-head />
</head>

<body class="bg-stone-50 antialiased">
    @include('layouts.navigation')
    <main>
        @yield('content')
    </main>

    @if (session('success') || session('error') || session('info'))
        <div x-data="{
            show: true,
            type: '{{ session('success') ? 'success' : (session('error') ? 'error' : 'info') }}',
            message: '{{ addslashes(session('success') ?? (session('error') ?? session('info'))) }}'
        }" x-show="show" x-init="setTimeout(() => show = false, 5000)"
            x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-x-4"
            x-transition:enter-end="opacity-100 translate-x-0" x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 translate-x-4"
            class="fixed top-4 right-4 z-[100] w-full max-w-sm" style="display: none;">
            <div class="flex items-start gap-3 px-4 py-3.5 rounded-xl shadow-lg border text-sm"
                :class="{
                    'bg-green-50 border-green-200 text-green-800': type === 'success',
                    'bg-red-50 border-red-200 text-red-800': type === 'error',
                    'bg-blue-50 border-blue-200 text-blue-800': type === 'info',
                }">
                <div class="shrink-0 mt-0.5">
                    <template x-if="type === 'success'">
                        <x-heroicon-o-check-circle class="w-5 h-5 text-green-500" />
                    </template>
                    <template x-if="type === 'error'">
                        <x-heroicon-o-x-circle class="w-5 h-5 text-red-500" />
                    </template>
                    <template x-if="type === 'info'">
                        <x-heroicon-o-information-circle class="w-5 h-5 text-blue-500" />
                    </template>
                </div>
                <p class="flex-1 leading-snug" x-text="message"></p>
                <button @click="show = false" class="shrink-0 opacity-50 hover:opacity-100 transition-opacity -mr-1">
                    <x-heroicon-o-x-mark class="w-4 h-4" />
                </button>
            </div>
        </div>
    @endif
</body>

</html>
