<x-app-layout>
    <div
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
        @include ('class-content.partials.back', ['section' => 'disciplinas'])

        <h1 class="text-lg font-semibold">
            {{ $classDiscipline ? 'Editar disciplina' : 'Adicionar disciplina' }}
        </h1>

        <form
            method="POST"
            action="{{ $classDiscipline ? route('class.disciplines.update', [$schoolClass, $classDiscipline]) : route('class.disciplines.store', $schoolClass) }}"
            class="flex flex-col gap-regular"
        >
            @csrf
            @if ($classDiscipline)
                @method('PUT')
            @endif

            <div class="flex flex-col gap-smaller">
                <label for="discipline_id" class="text-sm font-semibold">Disciplina</label>

                @if ($classDiscipline)
                    <p class="rounded-small border border-border p-small">
                        {{ $classDiscipline->discipline->name }}
                    </p>
                @else
                    <select
                        id="discipline_id"
                        name="discipline_id"
                        x-model="selected"
                        x-on:change="selected = $event.target.value"
                        required
                        class="w-full rounded-small border border-border bg-bg-primary p-small text-text"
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
                    <label for="custom_discipline_name" class="text-sm font-semibold">
                        Nome da disciplina de curso
                    </label>
                    <input
                        id="custom_discipline_name"
                        type="text"
                        name="custom_discipline_name"
                        maxlength="255"
                        value="{{ old('custom_discipline_name') }}"
                        placeholder="Ex: Programação Web I"
                        x-bind:required="isCustomCourse"
                        x-bind:disabled="!isCustomCourse"
                        class="w-full rounded-small border border-border bg-bg-primary p-small text-text"
                    />
                    <x-input-error :messages="$errors->get('custom_discipline_name')" />
                </div>
            @endif

            <div class="flex flex-col gap-smaller">
                <label for="color_id" class="text-sm font-semibold">Cor</label>
                <select
                    id="color_id"
                    name="color_id"
                    x-bind:disabled="isCourse"
                    class="w-full rounded-small border border-border bg-bg-primary p-small text-text"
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
                <p x-show="isCourse" x-cloak class="text-xs">
                    Disciplina de curso: a cor é sempre cinza.
                </p>
                <x-input-error :messages="$errors->get('color_id')" />
            </div>

            <div class="flex flex-col gap-small">
                <span class="text-sm font-semibold">Professores (no máximo {{ $maxTeachers }})</span>

                @for ($i = 0; $i < $maxTeachers; $i++)
                    @php
                        $row = old("teachers.$i", $assigned[$i] ?? []);
                    @endphp
                    <select
                        id="teacher_{{ $i }}"
                        name="teachers[{{ $i }}][id]"
                        class="js-discipline-teacher w-full rounded-small border border-border bg-bg-primary p-small text-text"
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
                @endfor

                @foreach ($errors->get('teachers') as $message)
                    <p class="text-xs text-red-500">{{ $message }}</p>
                @endforeach
                @foreach (collect($errors->get('teachers.*'))->flatten() as $message)
                    <p class="text-xs text-red-500">{{ $message }}</p>
                @endforeach
            </div>

            <div class="flex items-center gap-regular">
                <button
                    type="submit"
                    class="rounded-small bg-accent px-regular py-small text-sm font-semibold text-white hover:bg-accent-hover"
                >
                    Salvar
                </button>
                <a href="{{ route('school-class.show', [$schoolClass, 'secao' => 'disciplinas']) }}" class="text-sm underline">
                    Cancelar
                </a>
            </div>
        </form>
    </div>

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
</x-app-layout>
