<button
    {{
        $attributes->merge([
            'type' => 'submit',
            'class' =>
                'bg-accent text-white hover:bg-accent-hover flex items-center justify-center gap-small rounded-small border border-transparent p-small text-sm font-semibold tracking-wide uppercase',
        ])
    }}
>
    {{ $slot }}
</button>
