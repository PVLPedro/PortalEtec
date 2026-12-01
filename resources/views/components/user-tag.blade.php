@props(['identifier'])

<span
    {{ $attributes->class('inline-flex items-center rounded-small bg-bg-primary px-smaller font-mono text-xs text-secondary') }}
>
    #{{ $identifier }}
</span>
