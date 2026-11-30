<button
    {{
        $attributes->merge([
            'type' => '',
            'class' =>
                'flex cursor-pointer items-center justify-center gap-small rounded-small border p-small text-sm font-semibold tracking-wide uppercase',
        ])
    }}
>
    {{ $slot }}
</button>
