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
            {{ $slot }}
        </div>
    </div>
</body>

</html>
