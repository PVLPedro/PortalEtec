@php
    $user = auth()->user();
    $activeEtec = $user->activeEtec();
@endphp

<x-dropdown>
    <x-slot name="trigger">
        <x-lucide-school class="size-6 shrink-0" />
        <span class="text-nowrap">
            {{ $activeEtec->name }}
            <span class="text-secondary">({{ $activeEtec->code }})</span>
        </span>
        <x-lucide-chevron-down class="size-5 shrink-0" />
    </x-slot>

    <x-slot name="header">Trocar de Etec</x-slot>

    <x-slot name="content">
        @foreach ($user->etecs as $etec)
            <x-dropdown-link
                href="#"
                data-etec-id="{{ $etec->id }}"
                :class="$etec->id === $activeEtec->id ? 'text-accent' : ''"
            >
                <span>
                    {{ $etec->name }}
                    <span class="text-secondary">({{ $etec->code }})</span>
                </span>
                @if ($etec->id === $activeEtec->id)
                    <x-lucide-check class="ml-auto size-4 shrink-0" />
                @endif
            </x-dropdown-link>
        @endforeach
    </x-slot>
</x-dropdown>

@push ('scripts')
    <script>
        const activeEtecId = '{{ $activeEtec->id }}';

        document.addEventListener('click', async function (event) {
            const link = event.target.closest('[data-etec-id]');

            if (!link) return;

            event.preventDefault();

            const etecId = link.dataset.etecId;

            // Já é a Etec ativa, nada a fazer
            if (etecId === activeEtecId) return;

            try {
                const response = await fetch('{{ route('etec-context.switch') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ etec_id: etecId }),
                });

                if (!response.ok) {
                    throw new Error('Falha ao trocar de Etec');
                }

                // Recarrega a página pra refletir os dados da nova Etec ativa
                window.location.reload();
            } catch (error) {
                console.error(error);
                alert('Não foi possível trocar de Etec. Tente novamente.');
            }
        });
    </script>
@endpush