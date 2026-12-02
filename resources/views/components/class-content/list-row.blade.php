@props(['index', 'expandColumn' => true])

{{--
    Slots: default = células na ordem das colunas (sem ações/expansão),
           actions = botões de ação (opcional), expansion = conteúdo da linha extra (opcional).
    $expandColumn: false em listas sem coluna de expandir (ex.: membros).
    Usa o estado de <x-class-content.section> (isItemVisible, expanded, toggleExpanded).
--}}
<div
    x-show="isItemVisible({{ $index }})"
    {{ $attributes->class('col-span-full grid grid-cols-subgrid border-t border-t-border') }}
>
    <div class="group col-span-full grid grid-cols-subgrid items-center gap-smaller p-smaller">
        {{ $slot }}

        <div class="flex items-center">{{ $actions ?? '' }}</div>

        @if (isset($expansion))
            <button
                type="button"
                @click="toggleExpanded({{ $index }})"
                x-bind:aria-expanded="expanded === {{ $index }}"
                class="group/tooltip relative flex items-center justify-center rounded-regular text-border group-hover:text-accent hover:bg-bg-secondary-hover"
                x-bind:class="expanded === {{ $index }} && 'text-accent'"
            >
                <span class="flex size-16 items-center justify-center">
                    <x-lucide-list-chevrons-up-down class="size-6" x-show="expanded !== {{ $index }}" />
                    <x-lucide-list-chevrons-down-up class="size-6" x-show="expanded === {{ $index }}" x-cloak />
                    <x-tooltip> Detalhes </x-tooltip>
                </span>
            </button>
        @elseif ($expandColumn)
            <span></span>
        @endif
    </div>

    @if (isset($expansion))
        <div
            x-show="expanded === {{ $index }}"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            class="col-span-full border-t border-t-border bg-bg-primary p-regular"
        >
            {{ $expansion }}
        </div>
    @endif
</div>
