@props (['label', 'emptyText', 'color' => '--color-school-class'])

{{-- Usa o estado Alpine de <x-class-content.section> (ou de um x-data equivalente) --}}
<div
    class="flex flex-col items-center justify-center gap-small"
    style="--pagination-color: var({{ $color }})"
>
    <span class="flex items-center gap-smaller text-sm/tight font-medium">
        Páginas
        <x-dot />
        <span
            x-text="
                totalItems === 0
                    ? '{{ $emptyText }}'
                    : `Exibindo ${rangeStart}-${rangeEnd} de ${totalItems} {{ $label }}`
            "
        ></span>
        <x-dot />
        <span class="flex items-center gap-smaller">
            <button
                type="button"
                class="flex size-8 items-center justify-center rounded-small border-2 font-semibold"
                x-bind:class="
                    perPage === 10
                        ? 'bg-(--pagination-color) border-(--pagination-color) text-text-white'
                        : 'bg-bg-primary border-border text-text hover:bg-bg-primary-hover'
                "
                @click="setPerPage(10)"
            >
                10
            </button>
            <button
                type="button"
                class="flex size-8 items-center justify-center rounded-small border-2 font-semibold"
                x-bind:class="
                    perPage === 20
                        ? 'bg-(--pagination-color) border-(--pagination-color) text-text-white'
                        : 'bg-bg-primary border-border text-text hover:bg-bg-primary-hover'
                "
                @click="setPerPage(20)"
            >
                20
            </button>
        </span>
    </span>

    <div class="flex items-center justify-center gap-small">
        <button
            type="button"
            class="flex size-8 items-center justify-center rounded-small border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-bg-primary"
            @click="prevPage()"
            x-bind:disabled="currentPage === 1"
        >
            <x-lucide-chevron-left class="size-4" />
        </button>

        <template x-for="page in totalPages" :key="page">
            <span
                class="flex size-8 cursor-pointer items-center justify-center rounded-small border-2 p-regular text-sm/tight font-medium"
                x-bind:class="
                    page === currentPage
                        ? 'bg-(--pagination-color) border-(--pagination-color) font-semibold text-text-white'
                        : 'bg-bg-primary border-border text-text hover:bg-bg-primary-hover'
                "
                x-text="page"
                @click="goToPage(page)"
            ></span>
        </template>

        <button
            type="button"
            class="flex size-8 items-center justify-center rounded-small border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover disabled:cursor-not-allowed disabled:opacity-40 disabled:hover:bg-bg-primary"
            @click="nextPage()"
            x-bind:disabled="currentPage === totalPages"
        >
            <x-lucide-chevron-right class="size-4" />
        </button>
    </div>
</div>
