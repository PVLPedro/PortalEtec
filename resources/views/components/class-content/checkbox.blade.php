<span class="relative flex size-6 shrink-0 items-center justify-center">
    <input
        type="checkbox"
        {{
            $attributes->class(
                'peer size-6 appearance-none rounded-small border-2 border-border shadow-md bg-bg-inout checked:bg-accent hover:bg-accent-bg checked:hover:bg-accent-hover',
            )
        }}
    />
    <x-lucide-check
        class="pointer-events-none absolute top-1/2 left-1/2 hidden size-4 -translate-1/2 stroke-3 peer-checked:block peer-checked:text-text-white peer-hover:block peer-hover:text-text peer-hover:opacity-50 peer-checked:peer-hover:text-text-white peer-checked:peer-hover:opacity-100"
    />
</span>
