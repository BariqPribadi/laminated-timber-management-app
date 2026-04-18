@props(['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'text-green-800 hover:text-green-900 font-medium']) }}>
    {{ $slot }}
</a>
