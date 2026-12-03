@php
    $activityItems = collect($classContent['activities'])->concat($classContent['materials'])->values();
    $manageIds = $classContent['manageActivityIds'];

    $create =
        count($manageIds) > 0
            ? [
                'href' => route('class.activities.create', $schoolClass),
                'label' => 'Nova Atividade ou Material',
                'icon' => 'file-plus',
            ]
            : null;

    $search = $activityItems->map(
        fn($item) => implode(' ', [
            $item->title,
            $item->schoolClassDiscipline->discipline->name,
            $item->author?->name,
            $item->side?->name,
        ]),
    );
@endphp

<x-class-content.section id="activitiesSection" :items="$search">
    <x-class-content.toolbar
        title="Atividades da Turma"
        icon="file-search-corner"
        search-id="activity-search"
        placeholder="Pesquisar Atividade (Título, Disciplina ou Autor)"
        :create="$create"
    >
        <form method="GET" action="{{ route('school-class.show', $schoolClass) }}">
            <input type="hidden" name="secao" value="atividades" />
            <select
                id="activity-discipline-filter"
                name="disciplina"
                onchange="this.form.submit()"
                class="rounded-small border border-border bg-bg-secondary p-small text-base text-text"
            >
                <option value="">Todas as disciplinas</option>
                @foreach ($classContent['classDisciplines'] as $item)
                    <option
                        value="{{ $item->id }}"
                        @selected ($classContent['selectedDiscipline'] === $item->id)
                    >
                        {{ $item->discipline->name }}
                    </option>
                @endforeach
            </select>
        </form>
    </x-class-content.toolbar>

    <x-class-content.pagination
        label="Atividades e Materiais"
        empty-text="Nenhuma atividade ou material"
    />

    <x-class-content.list
        columns="grid-cols-[auto_1fr_auto_auto_auto_auto]"
        :headers="['', 'Atividade', 'Entrega', 'Tipo', '', '']"
        empty="Nenhuma atividade ou material publicado ainda."
        no-results="Nenhuma atividade ou material encontrado com os termos pesquisados."
        :create="$create"
    >
        @foreach ($activityItems as $item)
            @php
                $discipline = $item->schoolClassDiscipline;
                $isMaterial = $item->isMaterial();
            @endphp

            <x-class-content.list-row :index="$loop->index">
                <x-class-content.icon-box
                    :icon="$discipline->discipline->icon?->code ?? $schoolClass->icon->code"
                    :color="$discipline->color->code"
                />

                <x-class-content.cell :href="route('class.activities.show', [$schoolClass, $item])">
                    {{ $item->title }}
                    <x-slot name="secondary">
                        {{ $discipline->discipline->name }}
                    </x-slot>
                </x-class-content.cell>

                <x-class-content.cell>
                    @if ($item->deadline)
                        {{ $item->deadline->format('d/m/Y') }}
                        <x-slot name="secondary">
                            {{ $item->deadline->format('H\hi') }}
                        </x-slot>
                    @else
                        Sem data
                    @endif
                </x-class-content.cell>

                <div class="flex items-center p-regular">
                    <x-tag class="text-sm">{{
                        $isMaterial
                            ? 'Material'
                            : 'Atividade'
                    }}</x-tag>
                </div>

                <x-slot name="actions">
                    <x-class-content.row-actions
                        :can="in_array($item->school_class_discipline_id, $manageIds, true)"
                        :edit="route('class.activities.edit', [$schoolClass, $item])"
                        :destroy="route('class.activities.destroy', [$schoolClass, $item])"
                        :name="($isMaterial ? 'o material ' : 'a atividade ') . $item->title"
                        :label="$isMaterial ? 'Excluir material' : 'Excluir atividade'"
                    />
                </x-slot>

                <x-slot name="expansion">
                    <div class="grid grid-cols-[repeat(auto-fit,minmax(12rem,1fr))] gap-regular">
                        <x-class-content.detail label="Postada em" icon="clock">
                            {{ $item->created_at->format('d/m/Y') }}
                            <x-dot />
                            {{ $item->created_at->format('H\hi') }}
                        </x-class-content.detail>

                        <x-class-content.detail label="Autor" icon="user">
                            <x-class-content.person :user="$item->author" />
                        </x-class-content.detail>

                        <x-class-content.detail label="Arquivos" icon="link">
                            {{
                                trans_choice(
                                    '{0} Sem arquivos|{1} :count arquivo|[2,*] :count arquivos',
                                    $item->files->count(),
                                )
                            }}
                        </x-class-content.detail>

                        <x-class-content.detail label="Comentários" icon="message-square-text">
                            {{
                                $item->comments_enabled
                                    ? trans_choice(
                                        '{0} Sem comentários|{1} :count comentário|[2,*] :count comentários',
                                        $item->comments->count(),
                                    )
                                    : 'Desabilitados'
                            }}
                        </x-class-content.detail>

                        <x-class-content.detail label="Lado" icon="users">
                            @if ($item->side)
                                {{ $item->side->name }}
                            @else
                                Turma inteira
                            @endif
                        </x-class-content.detail>
                    </div>
                </x-slot>
            </x-class-content.list-row>
        @endforeach
    </x-class-content.list>
</x-class-content.section>
