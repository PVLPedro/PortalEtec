@props (['icon' => null, 'day' => null])

<div
    {{
        $attributes->merge([
            'class' =>
                'flex items-center gap-small rounded-small border-2 border-border bg-bg-tertiary p-small',
        ])
    }}
>
    @if ($icon)
        <x-dynamic-component :component="'lucide-' . $icon" class="text-secondary" />
    @endif

    @if ($day)
        {{ $day }}
    @endif
    <x-secondary-text>{{ $slot }}</x-secondary-text>
</div>
