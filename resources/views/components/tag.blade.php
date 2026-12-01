<span
    {{
        $attributes->merge([
            'class' =>
                'inline-flex items-center rounded-small bg-bg-primary font-semibold px-smaller text-secondary',
        ])
    }}
>
    {{ $slot }}
</span>
