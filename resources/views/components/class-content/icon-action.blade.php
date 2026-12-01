@props (['icon', 'label', 'href' => null, 'tone' => 'accent'])

@php
    $classes =
        'group/tooltip relative flex items-center justify-center rounded-regular text-border hover:bg-bg-secondary-hover ' .
        ($tone === 'danger' ? 'group-hover:text-danger' : 'group-hover:text-accent');
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>
        <span class="flex size-16 items-center justify-center">
            <x-dynamic-component :component="'lucide-' . $icon" class="size-6" />
            <x-tooltip> {{ $label }} </x-tooltip>
        </span>
    </a>
@else
    <button type="button" {{ $attributes->class($classes) }}>
        <span class="flex size-16 items-center justify-center">
            <x-dynamic-component :component="'lucide-' . $icon" class="size-6" />
            <x-tooltip> {{ $label }} </x-tooltip>
        </span>
    </button>
@endif
