@php
    $schoolClass = $dashboard['schoolClass'];

    // Cor da turma; sem turma (ou sem cor) cai no accent.
    $classColor = $schoolClass?->color?->code ?? 'accent';

    if ($schoolClass) {
        $activitiesUrl = route('school-class.show', [$schoolClass, 'secao' => 'atividades']);
        $announcementsUrl = route('school-class.show', [$schoolClass, 'secao' => 'comunicados']);
        $disciplinesUrl = route('school-class.show', [$schoolClass, 'secao' => 'disciplinas']);

        $available = $dashboard['available'];
        $expired = $dashboard['expired'];
        $announcement = $dashboard['announcement'];
    }
@endphp

<x-app-layout>
    <style>
        :root {
            --color-school-class: var(--color-{{ $classColor }});
            --color-school-class-bg: var(--color-{{ $classColor }}-bg);
        }
    </style>

    <div class="flex size-full flex-col gap-regular *:w-full">
        <div class="flex items-center gap-regular">
            <h2 class="flex-1 text-xl font-semibold">Visão Geral do Aluno</h2>
        </div>

        @if (session('status'))
            <div class="rounded-small bg-accent-bg p-regular text-accent">
                {{ session('status') }}
            </div>
        @endif

        @if (!$schoolClass)
            <x-card class="flex flex-col gap-small">
                <h3 class="text-lg font-semibold">Sem turma por enquanto</h3>
                <p class="text-secondary">Quando você for adicionado a uma turma, suas atividades, comunicados e disciplinas aparecem aqui.</p>
            </x-card>
        @else
            {{-- Atividades --}}
            <x-card class="flex flex-col gap-regular">
                <x-dashboard.section-title title="Atividades" :href="$activitiesUrl" />

                <div class="grid gap-regular lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
                    <div class="grid content-start gap-regular xl:grid-cols-2">
                        <x-dashboard.activity-card
                            :activity="$dashboard['latestActivity']"
                            :school-class="$schoolClass"
                            :label="
                                $dashboard['latestActivity']?->isMaterial()
        ? 'Último material postado'
        : 'Última atividade postada'
                            "
                            empty="Nenhuma atividade postada ainda"
                            icon="notebook"
                        />

                        <x-dashboard.activity-card
                            :activity="$dashboard['nextActivity']"
                            :school-class="$schoolClass"
                            label="Próxima atividade na agenda"
                            empty="Nenhuma entrega à vista"
                            icon="calendar-clock"
                        />

                        {{-- Disponíveis: prazo ainda não venceu --}}
                        <x-class-content.card
                            title="Atividades Disponíveis"
                            :href="$activitiesUrl"
                            icon="circle-check"
                        >
                            <span class="text-secondary">
                                {{
                                    trans_choice(
                                        '{0} Nenhuma atividade para entregar|{1} :count atividade para entregar|[2,*] :count atividades para entregar',
                                        $available['count'],
                                    )
                                }}
                            </span>

                            <x-slot
                                name="details"
                                class="col-span-2 flex flex-col flex-wrap items-center justify-start gap-smaller text-sm text-secondary *:w-full"
                            >
                                @if ($available['count'] > 0)
                                    <x-class-content.chip icon="calendar">
                                        {{
                                            trans_choice(
                                                '{0} Nenhuma expira neste mês|{1} :count expira neste mês|[2,*] :count expiram neste mês',
                                                $available['endingThisMonth'],
                                            )
                                        }}
                                    </x-class-content.chip>
                                    <x-class-content.chip icon="calendar-clock">
                                        Próximo prazo:
                                        <x-dashboard.deadline
                                            :deadline="$available['nearest']->deadline"
                                        />
                                    </x-class-content.chip>
                                @endif
                            </x-slot>
                        </x-class-content.card>

                        {{-- Expiradas: prazo já venceu --}}
                        <x-class-content.card
                            title="Atividades Expiradas"
                            :href="$activitiesUrl"
                            icon="circle-x"
                        >
                            <span class="text-secondary">
                                {{
                                    trans_choice(
                                        '{0} Nenhuma atividade expirada|{1} :count atividade expirada|[2,*] :count atividades expiradas',
                                        $expired['count'],
                                    )
                                }}
                            </span>

                            <x-slot
                                name="details"
                                class="col-span-2 flex flex-col flex-wrap items-center justify-start gap-smaller text-sm text-secondary *:w-full"
                            >
                                @if ($expired['count'] > 0)
                                    <x-class-content.chip icon="calendar">
                                        {{
                                            trans_choice(
                                                '{0} Nenhuma expirou neste mês|{1} :count expirou neste mês|[2,*] :count expiraram neste mês',
                                                $expired['endedThisMonth'],
                                            )
                                        }}
                                    </x-class-content.chip>
                                    <x-class-content.chip icon="calendar-clock">
                                        A expirar:
                                        <x-dashboard.deadline
                                            :deadline="$expired['latest']->deadline"
                                        />
                                    </x-class-content.chip>
                                @else
                                    <x-class-content.chip>
                                        {{
                                            trans_choice(
                                                '{0} Nenhuma atividade expirada|{1} :count atividade expirada|[2,*] :count atividades expiradas',
                                                $expired['count'],
                                            )
                                        }}
                                    </x-class-content.chip>
                                @endif
                            </x-slot>
                        </x-class-content.card>
                    </div>

                    <x-dashboard.calendar :events="$dashboard['events']" />
                </div>
            </x-card>

            {{-- Comunicados --}}
            <x-card class="flex flex-col gap-regular">
                <x-dashboard.section-title title="Comunicados" :href="$announcementsUrl" />

                @if ($announcement)
                    <x-class-content.card
                        :title="$announcement->title"
                        :href="
                            route('school-class.show', [
        $schoolClass,
        'secao' => 'comunicados',
        'comunicado' => $announcement->id,
    ])
                        "
                        icon="message-square-text"
                    >
                        <span class="text-secondary">Último comunicado postado</span>

                        <x-slot
                            name="details"
                            class="col-span-2 flex flex-wrap items-center justify-start gap-smaller text-sm text-secondary"
                        >
                            <x-class-content.chip icon="user">
                                Postado por
                                <x-class-content.person :user="$announcement->author" />
                            </x-class-content.chip>
                            <x-class-content.chip icon="clock">
                                {{ $announcement->created_at->format('d/m/Y') }} às {{ $announcement->created_at->format('H\hi') }}
                                <x-dot />
                                {{
                                    $announcement->created_at
                                        ->locale('pt_BR')
                                        ->diffForHumans()
                                }}
                            </x-class-content.chip>
                        </x-slot>
                    </x-class-content.card>
                @else
                    <x-class-content.card
                        title="Nenhum comunicado publicado ainda"
                        :href="$announcementsUrl"
                        icon="message-square-text"
                    >
                        <span class="text-secondary">Último comunicado postado</span>
                    </x-class-content.card>
                @endif
            </x-card>

            {{-- Disciplinas --}}
            <x-card class="flex flex-col gap-regular">
                <x-dashboard.section-title
                    title="Disciplinas"
                    :href="$disciplinesUrl"
                    info="Atualizações na última semana"
                />

                @if ($dashboard['classDisciplines']->isEmpty())
                    <p class="text-secondary">Nenhuma disciplina criada ainda.</p>
                @else
                    <div class="flex snap-x gap-regular overflow-x-auto pb-small">
                        @foreach ($dashboard['classDisciplines'] as $item)
                            @php
                                $updates = $dashboard['updates'][$item->id] ?? 0;
                            @endphp

                            <x-class-content.card
                                class="w-80 shrink-0 snap-start"
                                :title="$item->discipline->name"
                                :href="route('school-class.show', [$schoolClass, 'secao' => 'atividades', 'disciplina' => $item->id])"
                                :icon="$item->discipline->icon?->code ?? $schoolClass->icon->code"
                                :color="$item->color->code"
                            >
                                <span class="text-secondary">
                                    {{
                                        trans_choice(
                                            '{0} Sem atualizações|{1} :count nova atualização|[2,*] :count novas atualizações',
                                            $updates,
                                        )
                                    }}
                                </span>
                            </x-class-content.card>
                        @endforeach
                    </div>
                @endif
            </x-card>
        @endif
    </div>
</x-app-layout>
