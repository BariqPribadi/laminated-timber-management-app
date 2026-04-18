@props(['type' => 'text', 'name', 'label', 'value' => '', 'autocomplete' => ''])

<div {{ $attributes->only('class')->merge(['class' => 'mb-4']) }}>
    <x-form.input-label :for="$name" :value="$label" />
    <x-form.input-text :id="$name" :type="$type" :name="$name" :value="$value" :autocomplete="$autocomplete"
        {{ $attributes->except('class') }} />
    @error($name)
        <p class="text-xs text-red-500 mt-1.5">{{ $message }}</p>
    @enderror
</div>
