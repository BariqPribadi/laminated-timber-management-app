@props(['disabled' => false])

@php
    $name = $attributes->get('name');
    $hasError = $errors->has($name);
    $borderClass = $hasError ? 'border-red-400 focus:ring-red-500' : 'border-gray-200 focus:ring-green-700';
@endphp

<input @disabled($disabled)
    {{ $attributes->merge(['class' => 'w-full border rounded-lg px-3 py-2.5 text-sm text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-2 focus:border-transparent ' . $borderClass]) }}>
