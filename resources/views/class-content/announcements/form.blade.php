<x-class-content.page
    :school-class="$schoolClass"
    section="comunicados"
    :title="$announcement ? 'Editar Comunicado' : 'Novo Comunicado'"
>
    <form
        method="POST"
        action="{{ $announcement ? route('class.announcements.update', [$schoolClass, $announcement]) : route('class.announcements.store', $schoolClass) }}"
        class="flex max-w-xl flex-col gap-regular"
    >
        @csrf
        @if ($announcement)
            @method ('PUT')
        @endif

        <div class="flex flex-col gap-smaller">
            <x-input-label for="title"> Título </x-input-label>
            <input
                id="title"
                type="text"
                name="title"
                maxlength="120"
                required
                value="{{ old('title', $announcement?->title) }}"
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
            />
            <x-input-error :messages="$errors->get('title')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="body"> Mensagem </x-input-label>
            <textarea
                id="body"
                name="body"
                rows="6"
                maxlength="5000"
                required
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                >{{ old('body', $announcement?->body) }}</textarea
            >
            <x-input-error :messages="$errors->get('body')" />
        </div>

        <div class="flex justify-between">
            <x-primary-link
                :href="route('school-class.show', [$schoolClass, 'secao' => 'comunicados'])"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-link>
            <x-primary-button
                type="submit"
                class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
            >
                <x-lucide-check />
                {{
                    $announcement
                        ? 'Salvar'
                        : 'Publicar'
                }}
            </x-primary-button>
        </div>
    </form>
</x-class-content.page>
