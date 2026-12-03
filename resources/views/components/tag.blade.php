<span
    {{
        $attributes->merge([
            'class' =>
                'inline-flex items-center rounded-small bg-border-hover font-medium px-smaller text-secondary',
        ])
    }}
>
    {{ $slot }}
</span>
