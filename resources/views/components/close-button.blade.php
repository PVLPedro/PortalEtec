@props (['modal'])

<x-primary-button
    id="close-button"
    class="keep-auto absolute top-large right-large border-border bg-bg-primary hover:bg-bg-primary-hover"
    {{ $attributes }}
>
    <x-lucide-x />
</x-primary-button>
