@props (['href' => null])

@if ($href)
    <a
        {{
            $attributes->merge([
                'href' => $href,
                'class' =>
                    'flex items-center justify-center gap-small rounded-md border border-transparent bg-bg-primary px-regular py-small text-sm font-semibold text-secondary underline hover:bg-bg-secondary-hover',
            ])
        }}
    >
        {{ $slot }}
    </a>
@else
    <button
        {{
            $attributes->merge([
                'type' => 'submit',
                'class' =>
                    'flex items-center justify-center gap-small rounded-md border border-transparent bg-bg-primary px-regular py-small text-sm font-semibold text-secondary underline hover:bg-bg-secondary-hover',
            ])
        }}
    >
        {{ $slot }}
    </button>
@endif
