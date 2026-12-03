@props([
    'columns',
    'headers',
    'empty' => 'Nada por aqui ainda.',
    'noResults' => 'Nenhum resultado encontrado com os termos pesquisados.',
    'create' => null,
    'filterable' => true,
])

{{--
    Lista no padrão da tabela de membros.
    $columns: classe literal do grid, ex.: 'grid-cols-[auto_1fr_auto_auto_auto]'
    $headers: um rótulo por coluna ('' para colunas sem título)
    $create:  mesmo array do toolbar; vira o link do estado vazio (ou use o slot "emptyAction")
    $filterable: false em listas fora de <x-class-content.section> (sem busca/paginação), ex.: linhas de formulário
    Slots: default = linhas, above = faixa opcional acima do cabeçalho
--}}
<div {{ $attributes->class(['relative grid w-full rounded-regular border border-border', $columns]) }}>
    {{ $above ?? '' }}

    <div
        @class([
            'col-span-full grid grid-cols-subgrid items-center gap-smaller bg-(--color-school-class-bg) p-smaller',
            'rounded-t-regular' => ! isset($above),
        ])
    >
        @foreach ($headers as $header)
            @if ($header === '')
                <span></span>
            @else
                <span class="px-regular py-small text-sm font-semibold text-secondary">{{ $header }}</span>
            @endif
        @endforeach
    </div>

    {{ $slot }}

    @if (trim((string) $slot) === '')
        <div class="col-span-full flex items-center gap-regular border-t border-t-border p-regular">
            <p class="text-secondary">{{ $empty }}</p>

            @if (isset($emptyAction))
                {{ $emptyAction }}
            @elseif ($create)
                <x-form-link :href="$create['href']">
                    {{ $create['label'] }}
                    <x-slot name="icon">
                        <x-lucide-square-arrow-out-up-right class="size-4 stroke-3" />
                    </x-slot>
                </x-form-link>
            @endif
        </div>
    @endif

    @if ($filterable)
        <div
            x-show="totalItems === 0 && items.length > 0"
            x-cloak
            class="col-span-full border-t border-t-border p-regular"
        >
            <p class="text-secondary">{{ $noResults }}</p>
        </div>
    @endif
</div>
