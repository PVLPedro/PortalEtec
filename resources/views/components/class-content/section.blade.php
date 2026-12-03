@props(['id', 'items' => [], 'open' => null])

{{-- $items: um texto pesquisável por linha, na ordem em que as linhas são renderizadas --}}
{{-- $open: índice da linha que já abre expandida (e a página dela); null = nenhuma --}}
@php
    $searchIndex = collect($items)
        ->values()
        ->map(fn ($text, $index) => ['index' => $index, 'search' => mb_strtolower((string) $text)])
        ->all();
@endphp

<div
    x-show="section == '{{ $id }}'"
    x-cloak
    x-init="
        $watch('search', () => { currentPage = 1; expanded = null });
        @if ($open !== null)
            {{-- deep link (ex.: ?comunicado=ID): abre a página e a linha pedidas --}}
            currentPage = {{ intdiv((int) $open, 10) + 1 }};
            expanded = {{ (int) $open }};
        @endif
    "
    x-data="{
        perPage: 10,
        currentPage: 1,
        search: '',
        expanded: null,
        items: @js($searchIndex),
        get filteredItems() {
            const q = this.search.toLowerCase().trim();
            if (!q) return this.items;
            return this.items.filter((item) => item.search.includes(q));
        },
        get totalItems() {
            return this.filteredItems.length;
        },
        get totalPages() {
            return Math.max(1, Math.ceil(this.totalItems / this.perPage));
        },
        get rangeStart() {
            return this.totalItems === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        },
        get rangeEnd() {
            return Math.min(this.currentPage * this.perPage, this.totalItems);
        },
        get visibleIndexes() {
            const start = (this.currentPage - 1) * this.perPage;
            return this.filteredItems.slice(start, start + this.perPage).map((item) => item.index);
        },
        setPerPage(value) {
            this.perPage = value;
            this.currentPage = 1;
            this.expanded = null;
        },
        goToPage(page) {
            this.currentPage = Math.min(Math.max(page, 1), this.totalPages);
            this.expanded = null;
        },
        toggleExpanded(idx) {
            this.expanded = this.expanded === idx ? null : idx;
        },
        prevPage() {
            this.goToPage(this.currentPage - 1);
        },
        nextPage() {
            this.goToPage(this.currentPage + 1);
        },
        isItemVisible(idx) {
            return this.visibleIndexes.includes(idx);
        },
    }"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    {{ $attributes->class('flex flex-col gap-regular') }}
>
    {{ $slot }}
</div>
