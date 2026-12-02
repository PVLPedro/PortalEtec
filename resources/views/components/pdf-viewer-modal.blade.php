<template x-teleport="body">
<div
    x-data="{
        open: false,
        url: '',
        downloadUrl: '',
        name: '',
        type: 'pdf',
        zoom: 1,
        openViewer(detail) {
            this.url = detail.url;
            this.downloadUrl = detail.downloadUrl || detail.url;
            this.name = detail.name || 'Visualizador de Arquivo';
            this.type = detail.type || 'pdf';
            this.zoom = 1;
            this.open = true;
            document.body.classList.add('overflow-hidden');
        },
        closeViewer() {
            this.open = false;
            this.url = '';
            this.zoom = 1;
            document.body.classList.remove('overflow-hidden');
        },
        zoomIn() {
            this.zoom = Math.min(3, +(this.zoom + 0.25).toFixed(2));
        },
        zoomOut() {
            this.zoom = Math.max(0.5, +(this.zoom - 0.25).toFixed(2));
        },
        resetZoom() {
            this.zoom = 1;
        }
    }"
    @open-pdf.window="openViewer($event.detail)"
    @open-file.window="openViewer($event.detail)"
    @keydown.escape.window="if (open) closeViewer()"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/75 p-4 backdrop-blur-xs sm:p-6"
>
    <div
        @click.outside="closeViewer()"
        class="flex h-[85vh] w-full max-w-6xl flex-col overflow-hidden rounded-regular border border-border bg-bg-secondary shadow-2xl"
    >
        <div class="flex flex-wrap items-center justify-between gap-small border-b border-border bg-bg-primary px-regular py-small">
            <div class="flex min-w-0 flex-1 items-center gap-small">
                <template x-if="type === 'image'">
                    <x-lucide-image class="size-5 shrink-0 text-accent" />
                </template>
                <template x-if="type !== 'image'">
                    <x-lucide-file-text class="size-5 shrink-0 text-accent" />
                </template>
                <h3 class="truncate text-base font-semibold text-text" x-text="name"></h3>
            </div>

            <div class="flex shrink-0 items-center gap-smaller sm:gap-small">
                <template x-if="type === 'image'">
                    <div class="flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-smaller py-0.5">
                        <button
                            type="button"
                            @click="zoomOut()"
                            class="rounded-small p-1 text-secondary hover:bg-bg-secondary-hover hover:text-text"
                            title="Diminuir zoom"
                        >
                            <x-lucide-zoom-out class="size-4" />
                        </button>
                        <button
                            type="button"
                            @click="resetZoom()"
                            class="min-w-12 text-center text-xs font-semibold text-text hover:text-accent"
                            title="Resetar zoom"
                            x-text="Math.round(zoom * 100) + '%'"
                        ></button>
                        <button
                            type="button"
                            @click="zoomIn()"
                            class="rounded-small p-1 text-secondary hover:bg-bg-secondary-hover hover:text-text"
                            title="Aumentar zoom"
                        >
                            <x-lucide-zoom-in class="size-4" />
                        </button>
                    </div>
                </template>

                <a
                    :href="downloadUrl"
                    class="inline-flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-sm font-medium text-text hover:bg-bg-secondary-hover"
                >
                    <x-lucide-download class="size-4" />
                    <span class="hidden sm:inline">Baixar</span>
                </a>
                <a
                    :href="url"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-sm font-medium text-text hover:bg-bg-secondary-hover"
                >
                    <x-lucide-external-link class="size-4" />
                    <span class="hidden sm:inline">Nova aba</span>
                </a>
                <button
                    type="button"
                    @click="closeViewer()"
                    class="inline-flex items-center justify-center rounded-small border border-border bg-bg-secondary p-smaller text-secondary hover:bg-bg-secondary-hover hover:text-text"
                    aria-label="Fechar leitor"
                >
                    <x-lucide-x class="size-4" />
                </button>
            </div>
        </div>

        <div class="relative flex flex-1 items-center justify-center overflow-auto bg-neutral-900">
            <template x-if="open && url && type === 'pdf'">
                <iframe
                    :src="url + '#view=FitH'"
                    class="h-full w-full border-0"
                    title="Leitor de PDF"
                ></iframe>
            </template>

            <template x-if="open && url && type === 'image'">
                <div class="flex h-full w-full items-center justify-center overflow-auto p-4">
                    <img
                        :src="url"
                        :alt="name"
                        :style="'transform: scale(' + zoom + '); transform-origin: center center;'"
                        class="max-h-full max-w-full rounded-small object-contain shadow-lg transition-transform duration-150 select-none"
                    />
                </div>
            </template>
        </div>
    </div>
</div>
</template>
