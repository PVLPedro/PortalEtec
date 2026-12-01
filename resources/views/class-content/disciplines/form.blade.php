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
            selected: @js((string) old('discipline_id', $classDiscipline?->discipline_id)),
            get isCourse() {
                return this.courseIds.map(String).includes(String(this.selected));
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
                    required
                    class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
                >
                    <option value="">Selecione uma disciplina</option>
                    @foreach ($disciplines as $discipline)
                        <option value="{{ $discipline->id }}">{{ $discipline->name }}</option>
                    @endforeach
                </select>
                <x-input-error :messages="$errors->get('discipline_id')" />
            @endif
        </div>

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
                        name="teachers[{{ $i }}][id]"
                        class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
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
</x-class-content.page>
