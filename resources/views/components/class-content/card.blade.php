@props ([
    'title',
    'href' => null,
    'icon' => 'message-square-text',
    'color' => null,
    'tint' => true,
])

@php
    $hasActions = isset($actions) && $actions->isNotEmpty();
    $hasDetails = isset($details) && $details->isNotEmpty();
@endphp

<div
    {{
        $attributes->class([
            'relative grid gap-regular rounded-regular border-2 shadow-md border-border bg-bg-secondary p-regular',
            'grid-rows-[auto_auto_1fr]' => $hasDetails,
            'grid-rows-[auto_1fr]' => !$hasDetails,
            'grid-cols-[auto_1fr_auto]' => $hasActions,
            'grid-cols-[auto_1fr]' => !$hasActions,
            'hover:bg-bg-secondary-hover' => $href,
        ])
    }}
>
    <div
        @class ([
            'row-span-2 flex size-16 items-center justify-center rounded-small p-regular',
            'bg-(--color-school-class-bg) text-(--color-school-class)' => !$color && $tint,
            'text-(--color-school-class)' => !$color && !$tint
        ])
        @if ($color) style="background-color: var(--color-{{ $color }}-bg); color: var(--color-{{ $color }})" @endif
    >
        <x-dynamic-component :component="'lucide-' . $icon" class="size-8" />
    </div>

    <span class="flex self-start text-lg/tight font-medium">
        @if ($href)
            <a href="{{ $href }}" class="after:absolute after:inset-0">{{ $title }}</a>
        @else
            {{ $title }}
        @endif
    </span>

    @if ($hasActions)
        <div class="relative z-10 row-span-2 flex items-start gap-smaller">{{ $actions }}</div>
    @endif

    <span class="flex flex-wrap items-center gap-smaller self-start text-base/tight font-medium">
        {{ $slot }}
    </span>

    @if ($hasDetails)
        <div
            {{
                $details->attributes->merge([
                    'class' => '',
                ])
            }}
        >
            {{ $details }}
        </div>
    @endif
</div>
