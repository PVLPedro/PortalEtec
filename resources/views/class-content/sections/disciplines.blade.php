@php
    $disciplines = $classContent['classDisciplines'];
    $canManage = $classContent['canManageDisciplines'];

    $create = $canManage
        ? [
            'href' => route('class.disciplines.create', $schoolClass),
            'label' => 'Criar Disciplina',
            'icon' => 'book-plus',
        ]
        : null;

    $search = $disciplines->map(
        fn($item) => $item->discipline->name .
            ' ' .
            $classContent['disciplineTeachers'][$item->id]->pluck('name')->implode(' '),
    );
@endphp

<x-class-content.section id="disciplinesSection" :items="$search">
    <x-class-content.toolbar
        title="Disciplinas da Turma"
        icon="book-search"
        search-id="discipline-search"
        placeholder="Pesquisar Disciplina (Nome ou Professor)"
        :create="$create"
    />

    <x-class-content.pagination label="Disciplinas" empty-text="Nenhuma disciplina" />

    <x-class-content.list
        columns="grid-cols-[auto_1fr_auto_auto_auto]"
        :headers="['', 'Disciplina', 'Professores', '', '']"
        empty="Nenhuma Disciplina criada ainda."
        no-results="Nenhuma disciplina encontrada com os termos pesquisados."
        :create="$create"
    >
        @foreach ($disciplines as $item)
            @php
                $teachers = $classContent['disciplineTeachers'][$item->id];
            @endphp

            <x-class-content.list-row :index="$loop->index">
                <x-class-content.icon-box
                    :icon="$item->discipline->icon?->code ?? $schoolClass->icon->code"
                    :color="$item->color->code"
                />

                <x-class-content.cell
                    :href="route('school-class.show', [$schoolClass, 'secao' => 'atividades', 'disciplina' => $item->id])"
                >
                    {{ $item->discipline->name }}
                    <x-slot name="secondary">
                        {{
                            $item->isCourseDiscipline()
                                ? 'Disciplina de curso'
                                : 'Base Nacional'
                        }}
                    </x-slot>
                </x-class-content.cell>

                <x-class-content.cell class="text-secondary">
                    {{
                        trans_choice(
                            '{0} Nenhum professor|{1} :count professor|[2,*] :count professores',
                            $teachers->count(),
                        )
                    }}
                </x-class-content.cell>

                <x-slot name="actions">
                    <x-class-content.row-actions
                        :can="$canManage"
                        :edit="route('class.disciplines.edit', [$schoolClass, $item])"
                        :destroy="route('class.disciplines.destroy', [$schoolClass, $item])"
                        :name="'a disciplina ' . $item->discipline->name"
                        label="Excluir disciplina"
                    />
                </x-slot>

                <x-slot name="expansion">
                    <div class="flex flex-col gap-small">
                        @if ($teachers)
                            <x-secondary-text>Professores vinculados</x-secondary-text>
                            <div class="flex flex-wrap items-center gap-small">
                                @foreach ($teachers as $teacher)
                                    <x-class-content.chip icon="user">
                                        <x-class-content.person :user="$teacher" />
                                        <x-dot />
                                        {{
                                            $teacher->side_id
                                                ? $classContent['sideNames'][$teacher->side_id] ?? ''
                                                : 'Todos os Lados'
                                        }}
                                    </x-class-content.chip>
                                @endforeach
                            </div>
                        @else
                            <x-secondary-text>Nenhum professor vinculado.</x-secondary-text>
                        @endif
                    </div>
                </x-slot>
            </x-class-content.list-row>
        @endforeach
    </x-class-content.list>
</x-class-content.section>
