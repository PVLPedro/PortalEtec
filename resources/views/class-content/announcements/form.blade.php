<x-class-content.page
    :school-class="$schoolClass"
    section="comunicados"
    :title="$announcement ? 'Editar Comunicado' : 'Novo Comunicado'"
>
    <form
        method="POST"
        id="announcement-form"
        action="{{ $announcement ? route('class.announcements.update', [$schoolClass, $announcement]) : route('class.announcements.store', $schoolClass) }}"
        class="flex flex-col gap-larger *:space-y-small"
    >
        @csrf
        @if ($announcement)
            @method ('PUT')
        @endif

        {{-- Título --}}
        <div class="flex flex-col gap-smaller">
            <x-input-label for="title"> Título </x-input-label>
            <x-text-input
                id="title"
                type="text"
                name="title"
                maxlength="120"
                required
                value="{{ old('title', $announcement?->title) }}"
            />
            <x-input-error :messages="$errors->get('title')" />
        </div>

        {{-- Mensagem --}}
        <div class="flex flex-col gap-smaller">
            <x-input-label for="body"> Mensagem </x-input-label>
            <textarea
                id="body"
                name="body"
                rows="6"
                maxlength="5000"
                required
                class="flex h-64 w-full resize-none rounded-small border-2 border-border bg-bg-input p-small text-text shadow-md outline-0 focus:border-accent"
                >{{ old('body', $announcement?->body) }}</textarea
            >
            <x-input-error :messages="$errors->get('body')" />
        </div>

        <x-slot name="actions">
            <x-primary-link
                :href="route('school-class.show', [$schoolClass, 'secao' => 'comunicados'])"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-link>
            <x-primary-button
                type="submit"
                form="announcement-form"
                class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
            >
                <x-lucide-check />
                {{
                    $announcement
                        ? 'Salvar'
                        : 'Publicar'
                }}
            </x-primary-button>
        </x-slot>
    </form>
</x-class-content.page>
