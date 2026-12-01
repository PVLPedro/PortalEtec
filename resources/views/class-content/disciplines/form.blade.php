<x-class-content.page
    :school-class="$schoolClass"
    section="disciplinas"
    :title="$classDiscipline ? 'Editar Disciplina' : 'Criar Disciplina'"
>
    <form
        method="POST"
        action="{{ $classDiscipline ? route('class.disciplines.update', [$schoolClass, $classDiscipline]) : route('class.disciplines.store', $schoolClass) }}"
        class="flex max-w-xl flex-col gap-regular"
        x-data="{
            courseIds: @js($courseDisciplineIds),
            customOption: @js(\App\Http\Controllers\SchoolClassDisciplineController::CUSTOM_COURSE_OPTION),
            selected: @js((string) old('discipline_id', $classDiscipline?->discipline_id)),
            get isCustomCourse() {
                return String(this.selected) === this.customOption;
            },
            get isCourse() {
                return this.isCustomCourse || this.courseIds.map(String).includes(String(this.selected));
            },
        }"
    >
        @csrf
        @if ($classDiscipline)
            @method ('PUT')
        @endif

        <div class="flex flex-col gap-smaller">
            <x-input-label for="discipline_id"> Disciplina </x-input-label>

            @if ($classDiscipline)
                <p class="flex w-full items-center gap-small rounded-small border border-border p-small text-secondary text-text">
                    {{ $classDiscipline->discipline->name }}
                </p>
            @else
                <select
                    id="discipline_id"
                    name="discipline_id"
                    x-model="selected"
                    x-on:change="selected = $event.target.value"
                    required
                    class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                >
                    <option value="">Selecione uma disciplina</option>
                    <option
                        value="{{ \App\Http\Controllers\SchoolClassDisciplineController::CUSTOM_COURSE_OPTION }}"
                        @selected ((string) old('discipline_id') === \App\Http\Controllers\SchoolClassDisciplineController::CUSTOM_COURSE_OPTION)
                    >
                        Disciplina de curso (definir nome)
                    </option>
                    @foreach ($disciplines as $discipline)
                        <option
                            value="{{ $discipline->id }}"
                            @selected ((string) old('discipline_id') === (string) $discipline->id)
                        >
                            {{ $discipline->name }}
                        </option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('discipline_id')" />
            @endif
        </div>

        @if (! $classDiscipline)
            <div x-show="isCustomCourse" x-cloak class="flex flex-col gap-smaller">
                <x-input-label for="custom_discipline_name">
                    Nome da disciplina de curso
                </x-input-label>
                <input
                    id="custom_discipline_name"
                    type="text"
                    name="custom_discipline_name"
                    maxlength="255"
                    value="{{ old('custom_discipline_name') }}"
                    placeholder="Ex: Programação Web I"
                    x-bind:required="isCustomCourse"
                    x-bind:disabled="!isCustomCourse"
                    class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                />
                <x-input-error :messages="$errors->get('custom_discipline_name')" />
            </div>
        @endif

        <div class="flex flex-col gap-smaller">
            <x-input-label for="color_id"> Cor </x-input-label>
            <select
                id="color_id"
                name="color_id"
                x-bind:disabled="isCourse"
                class="flex w-full items-center gap-small rounded-small border border-border p-small text-text disabled:cursor-not-allowed disabled:text-text-disabled"
            >
                <option value="">Selecione uma cor</option>
                @foreach ($colors as $color)
                    <option
                        value="{{ $color->id }}"
                        @selected ((string) old('color_id', $classDiscipline?->color_id) === (string) $color->id)
                    >
                        {{ $color->name }}
                    </option>
                @endforeach
            </select>
            <div x-show="isCourse" x-cloak>
                <x-secondary-text>Disciplina de curso: a cor é sempre cinza.</x-secondary-text>
            </div>
            <x-input-error :messages="$errors->get('color_id')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label :value="'Professores (no máximo ' . $maxTeachers . ')'" />

            @for ($i = 0; $i < $maxTeachers; $i++)
                @php
                    $row = old("teachers.$i", $assigned[$i] ?? []);
                @endphp

                <div class="grid grid-cols-2 gap-small">
                    <select
                        id="teacher_{{ $i }}"
                        name="teachers[{{ $i }}][id]"
                        class="js-discipline-teacher flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                    >
                        <option value="">Nenhum professor</option>
                        @foreach ($availableTeachers as $teacher)
                            <option
                                value="{{ $teacher->id }}"
                                @selected ((string) ($row['id'] ?? '') === (string) $teacher->id)
                            >
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </select>

                    <select
                        name="teachers[{{ $i }}][side_id]"
                        class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                    >
                        <option value="">Todos os lados</option>
                        @foreach ($sides as $side)
                            <option
                                value="{{ $side->id }}"
                                @selected ((string) ($row['side_id'] ?? '') === (string) $side->id)
                            >
                                {{ $side->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endfor

            <x-input-error
                :messages="array_merge($errors->get('teachers'), collect($errors->get('teachers.*'))->flatten()->all())"
            />
        </div>

        <div class="flex justify-between">
            <x-primary-link
                :href="route('school-class.show', [$schoolClass, 'secao' => 'disciplinas'])"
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
                const disciplineEl = document.getElementById('discipline_id');
                if (disciplineEl) {
                    new Choices(disciplineEl, {
                        searchEnabled: true,
                        itemSelectText: '',
                        shouldSort: false,
                    });
                }

                const colorEl = document.getElementById('color_id');
                let colorChoices = null;
                if (colorEl) {
                    colorChoices = new Choices(colorEl, {
                        searchEnabled: true,
                        itemSelectText: '',
                        shouldSort: false,
                    });

                    const container = colorEl.closest('[x-data]');
                    const syncColorDisabled = () => {
                        if (!container || !window.Alpine) return;
                        const data = Alpine.$data(container);
                        if (data.isCourse) {
                            colorChoices.disable();
                        } else {
                            colorChoices.enable();
                        }
                    };

                    syncColorDisabled();
                    if (disciplineEl) {
                        disciplineEl.addEventListener('change', () => setTimeout(syncColorDisabled, 0));
                    }
                }

                document.querySelectorAll('.js-discipline-teacher').forEach((el) => {
                    new Choices(el, {
                        searchEnabled: true,
                        itemSelectText: '',
                        shouldSort: false,
                    });
                });
            });
        </script>
    @endpush
</x-class-content.page>
