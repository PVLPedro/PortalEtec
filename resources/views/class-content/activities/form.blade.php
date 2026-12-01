<x-class-content.page
    :school-class="$schoolClass"
    section="atividades"
    :title="$activity ? 'Editar Atividade' : 'Nova Atividade ou Material'"
>
    <form
        method="POST"
        enctype="multipart/form-data"
        action="{{ $activity ? route('class.activities.update', [$schoolClass, $activity]) : route('class.activities.store', $schoolClass) }}"
        class="flex max-w-xl flex-col gap-regular"
    >
        @csrf
        @if ($activity)
            @method ('PUT')
        @endif

        <div class="flex flex-col gap-smaller">
            <x-input-label for="school_class_discipline_id"> Disciplina </x-input-label>
            <select
                id="school_class_discipline_id"
                name="school_class_discipline_id"
                required
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
            >
                <option value="">Selecione uma disciplina</option>
                @foreach ($classDisciplines as $item)
                    <option
                        value="{{ $item->id }}"
                        @selected ((string) old(
                                'school_class_discipline_id',
                                $activity?->school_class_discipline_id
                            ) === (string) $item->id)
                    >
                        {{ $item->discipline->name }}
                    </option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('school_class_discipline_id')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="title"> Título </x-input-label>
            <input
                id="title"
                type="text"
                name="title"
                maxlength="120"
                required
                value="{{ old('title', $activity?->title) }}"
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
            />
            <x-input-error :messages="$errors->get('title')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="description"> Descrição </x-input-label>
            <textarea
                id="description"
                name="description"
                rows="5"
                maxlength="5000"
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                >{{
                    old(
                        'description',
                        $activity?->description,
                    )
                }}</textarea
            >
            <x-input-error :messages="$errors->get('description')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="deadline"> Data de entrega </x-input-label>
            <input
                id="deadline"
                type="datetime-local"
                name="deadline"
                value="{{ old('deadline', $activity?->deadline?->format('Y-m-d\TH:i')) }}"
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
            />
            <x-secondary-text>
                Deixe em branco para publicar como material de apoio (exige pelo menos um arquivo).
            </x-secondary-text>
            <x-input-error :messages="$errors->get('deadline')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="side_id"> Lado </x-input-label>
            <select
                id="side_id"
                name="side_id"
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
            >
                <option value="">Todos os alunos</option>
                @foreach ($sides as $side)
                    <option
                        value="{{ $side->id }}"
                        @selected ((string) old('side_id', $activity?->side_id) === (string) $side->id)
                    >
                        {{ $side->name }}
                    </option>
                @endforeach
            </select>
            <x-secondary-text>Com um lado definido, só alunos desse lado acessam.</x-secondary-text>
            <x-input-error :messages="$errors->get('side_id')" />
        </div>

        <label class="flex items-center gap-small text-sm font-medium">
            <x-class-content.checkbox
                name="comments_enabled"
                value="1"
                :checked="old('comments_enabled', $activity?->comments_enabled ?? true)"
            />
            Habilitar comentários
        </label>

        @if ($activity && $activity->files->isNotEmpty())
            <div class="flex flex-col gap-small rounded-regular border border-border p-regular">
                <x-input-label value="Arquivos atuais" />
                @foreach ($activity->files as $file)
                    <label class="flex items-center gap-small text-sm">
                        <x-class-content.checkbox name="remove_files[]" value="{{ $file->id }}" />
                        Remover {{ $file->original_name }}
                    </label>
                @endforeach

                <input
                    type="password"
                    name="password"
                    placeholder="Senha (necessária só se remover arquivos)"
                    class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                />
                <x-input-error :messages="$errors->get('password')" />
            </div>
        @endif

        <div class="flex flex-col gap-smaller">
            <x-input-label for="files">
                {{
                    $activity
                        ? 'Adicionar arquivos'
                        : 'Arquivos'
                }}
            </x-input-label>
            <input
                id="files"
                type="file"
                name="files[]"
                multiple
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-sm text-text file:mr-regular file:rounded-small file:border-0 file:bg-bg-primary file:p-smaller file:font-semibold file:text-text hover:file:bg-bg-primary-hover"
            />
            <x-secondary-text
                >Até {{ $maxFiles }} arquivos de {{ $maxFileMb }} MB cada.</x-secondary-text
            >
            <x-input-error
                :messages="array_merge($errors->get('files'), collect($errors->get('files.*'))->flatten()->all())"
            />
        </div>

        <div class="flex justify-between">
            <x-primary-link
                :href="route('school-class.show', [$schoolClass, 'secao' => 'atividades'])"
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
                Salvar
            </x-primary-button>
        </div>
    </form>

    @push ('scripts')
        <script>
            $(function () {
                const disciplineEl = document.getElementById('school_class_discipline_id');
                if (disciplineEl) {
                    new Choices(disciplineEl, {
                        searchEnabled: true,
                        itemSelectText: '',
                        shouldSort: false,
                    });
                }

                const sideEl = document.getElementById('side_id');
                if (sideEl) {
                    new Choices(sideEl, {
                        searchEnabled: false,
                        itemSelectText: '',
                        shouldSort: false,
                    });
                }
            });
        </script>
    @endpush
</x-class-content.page>
