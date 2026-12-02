<span
    {{
        $attributes->merge([
            'class' =>
                'inline-flex items-center rounded-small bg-border-hover font-medium p-smaller text-secondary',
        ])
    }}
>
    {{ $slot }}
</span>
