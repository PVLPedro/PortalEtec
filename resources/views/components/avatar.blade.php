@props(['name'])

@php
    $parts = collect(preg_split('/[.\s]+/', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY));

    $initials = $parts->count() > 1
        ? mb_substr($parts->first(), 0, 1) . mb_substr($parts->last(), 0, 1)
        : mb_substr($parts->first() ?? '', 0, 2);
@endphp

<div
    {{ $attributes->class('flex size-12 shrink-0 select-none items-center justify-center rounded-full bg-accent-bg font-semibold text-accent') }}
    aria-hidden="true"
>
    {{ mb_strtoupper($initials) }}
</div>
