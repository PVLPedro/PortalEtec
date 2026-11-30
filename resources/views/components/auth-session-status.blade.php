@props (['status'])

@if ($status)
    {{-- <div
        {{
            $attributes->merge([
                'class' => 'font-medium text-sm text-green-600',
            ])
        }}
    >
        {{ $status }}
    </div> --}}
    <div
        id="status"
        class="group fixed top-regular left-1/2 flex max-h-[90dvh] w-full max-w-120 -translate-x-1/2 cursor-pointer items-center justify-center gap-regular rounded-regular border-2 border-border bg-bg-secondary p-regular shadow-md hover:bg-bg-tertiary-hover"
    >
        <x-lucide-bell />
        <span class="font-medium"> {{ $status }} </span>
        <div
            class="absolute top-1/2 -right-regular hidden translate-x-full -translate-y-1/2 rounded-regular border-2 border-border bg-bg-tertiary p-small group-hover:flex"
        >
            <x-lucide-x />
        </div>
    </div>

    @push ('scripts')
        <script>
            const status = document.getElementById('status');

            status.addEventListener('click', () => {
                status.style.display = 'none';
            });
        </script>
    @endpush
@endif
