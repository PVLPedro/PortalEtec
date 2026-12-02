@php
    // Opção especial do select: o coordenador define o nome de uma disciplina de curso
    $customOption = \App\Http\Controllers\SchoolClassDisciplineController::CUSTOM_COURSE_OPTION;
@endphp

<x-class-content.page
    :school-class="$schoolClass"
    section="disciplinas"
    :title="$classDiscipline ? 'Editar Disciplina' : 'Criar Disciplina'"
>
    <form
        method="POST"
        id="discipline-form"
        action="{{ $classDiscipline ? route('class.disciplines.update', [$schoolClass, $classDiscipline]) : route('class.disciplines.store', $schoolClass) }}"
        class="grid grid-cols-2 gap-larger *:space-y-small"
        x-data="{
            courseIds: @js($courseDisciplineIds),
            customOption: @js($customOption),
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

        <div>
            {{-- Disciplina --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label for="discipline_id"> Disciplina </x-input-label>

                @if ($classDiscipline)
                    <p
                        class="flex w-full items-center rounded-small border-2 border-border bg-bg-primary-disabled p-small text-text-disabled"
                    >
                        {{ $classDiscipline->discipline->name }}
                    </p>
                @else
                    <x-class-content.select
                        id="discipline_id"
                        name="discipline_id"
                        placeholder="Selecione uma disciplina"
                        x-on:change="selected = $event.target.value"
                    >
                        <option
                            value="{{ $customOption }}"
                            @selected ((string) old('discipline_id') === $customOption)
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
                    </x-class-content.select>
                    <x-input-error :messages="$errors->get('discipline_id')" />
                @endif
            </div>

            {{-- Nome da disciplina de curso (só aparece quando a opção especial é escolhida) --}}
            @if (!$classDiscipline)
                <div x-show="isCustomCourse" x-cloak class="flex flex-col gap-smaller">
                    <x-input-label for="custom_discipline_name">
                        Nome da disciplina de curso
                    </x-input-label>
                    <x-text-input
                        id="custom_discipline_name"
                        type="text"
                        name="custom_discipline_name"
                        maxlength="255"
                        placeholder="Ex: Programação Web I"
                        value="{{ old('custom_discipline_name') }}"
                        x-bind:required="isCustomCourse"
                        x-bind:disabled="!isCustomCourse"
                    />
                    <x-input-error :messages="$errors->get('custom_discipline_name')" />
                </div>
            @endif

            {{-- Cor --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label for="color_id"> Cor </x-input-label>
                <x-class-content.select
                    id="color_id"
                    name="color_id"
                    placeholder="Selecione uma cor"
                    disabled-when="isCourse"
                >
                    @foreach ($colors as $color)
                        <option
                            value="{{ $color->id }}"
                            @selected ((string) old('color_id', $classDiscipline?->color_id) === (string) $color->id)
                        >
                            {{ $color->name }}
                        </option>
                    @endforeach
                </x-class-content.select>
                <div x-show="isCourse" x-cloak>
                    <x-form-info>Disciplina de curso: a cor é sempre cinza.</x-form-info>
                </div>
                <x-input-error :messages="$errors->get('color_id')" />
            </div>
        </div>

        <div>
            {{-- Professores (o lado não é mais definido aqui: o professor escolhe para quem posta ao criar a atividade) --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label :value="'Professores (no máximo ' . $maxTeachers . ')'" />

                @for ($i = 0; $i < $maxTeachers; $i++)
                    @php
                        $row = old("teachers.$i", $assigned[$i] ?? []);
                    @endphp

                    <x-class-content.select
                        :name="'teachers[' . $i . '][id]'"
                        placeholder="Nenhum professor"
                    >
                        @foreach ($availableTeachers as $teacher)
                            <option
                                value="{{ $teacher->id }}"
                                @selected ((string) ($row['id'] ?? '') === (string) $teacher->id)
                            >
                                {{ $teacher->name }}
                            </option>
                        @endforeach
                    </x-class-content.select>
                @endfor

                <x-input-error
                    :messages="array_merge($errors->get('teachers'), collect($errors->get('teachers.*'))->flatten()->all())"
                />
            </div>
        </div>

        <x-slot name="actions">
            <x-primary-link
                :href="route('school-class.show', [$schoolClass, 'secao' => 'disciplinas'])"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-link>
            <x-primary-button
                type="submit"
                form="discipline-form"
                class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
            >
                <x-lucide-check />
                Salvar
            </x-primary-button>
        </x-slot>
    </form>
</x-class-content.page>
