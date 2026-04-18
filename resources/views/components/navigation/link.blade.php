@props(['active', 'href'])

@php
    $classes =
        $active ?? false
            ? 'px-4 h-16 flex items-center text-sm font-medium border-b-2 transition-colors border-green-800 text-green-800'
            : 'px-4 h-16 flex items-center text-sm font-medium border-b-2 transition-colors border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300';
@endphp

<a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
