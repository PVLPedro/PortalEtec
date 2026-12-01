@props (['icon', 'color' => null, 'tint' => true])

<div
    @class ([
        'ml-small flex size-12 shrink-0 items-center justify-center rounded-small',
        'bg-(--color-school-class-bg) text-(--color-school-class)' => !$color && $tint,
        'text-(--color-school-class)' => !$color && !$tint
    ])
    @if ($color) style="background-color: var(--color-{{ $color }}-bg); color: var(--color-{{ $color }})" @endif
>
    <x-dynamic-component :component="'lucide-' . $icon" class="size-6" />
</div>
