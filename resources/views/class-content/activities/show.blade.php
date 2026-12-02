@php
    $classDiscipline = $activity->schoolClassDiscipline;
    $disciplineColor = $classDiscipline->color->code;
    $disciplineIcon = $classDiscipline->discipline->icon?->code ?? $schoolClass->icon->code;

    $isMaterial = $activity->isMaterial();
    $deadline = $activity->deadline;
    $files = $activity->files;
    $commentsCount = $activity->comments->count();
    $deleteName = ($isMaterial ? 'o material ' : 'a atividade ') . $activity->title;

    // Situação (derivada da data de entrega)
    if ($isMaterial) {
        $status = [
            'label' => 'Material de apoio',
            'detail' => 'Sem data de entrega',
            'icon' => 'book-open',
        ];
    } elseif ($deadline->isPast()) {
        $status = [
            'label' => 'Encerrada',
            'detail' => $deadline->locale('pt_BR')->diffForHumans(),
            'icon' => 'circle-x',
        ];
    } else {
        $status = [
            'label' => 'Aberta',
            'detail' => 'encerra ' . $deadline->locale('pt_BR')->diffForHumans(),
            'icon' => 'circle-check',
        ];
    }

    $formatSize = fn($bytes) => $bytes >= 1048576
        ? number_format($bytes / 1048576, 1, ',', '.') . ' MB'
        : number_format(max(1, round($bytes / 1024)), 0, ',', '.') . ' KB';

    $filesSearch = $files->map(fn($file) => $file->original_name);

    $tabs = [
        'situationSection' => ['label' => 'Situação', 'icon' => 'info'],
        'filesSection' => ['label' => 'Arquivos', 'icon' => 'paperclip'],
        'commentsSection' => ['label' => 'Comentários', 'icon' => 'message-square-text'],
    ];
@endphp

<x-class-content.page
    :school-class="$schoolClass"
    section="atividades"
    :title="$isMaterial ? 'Material de Apoio' : 'Atividade'"
    :card="false"
>
    <style>
        :root {
            --color-school-class-discipline: var(--color-{{ $disciplineColor }});
            --color-school-class-discipline-bg: var(--color-{{ $disciplineColor }}-bg);
        }
    </style>

    <div x-data="{ section: 'situationSection' }" class="contents">
        {{-- Cabeçalho (mesmo padrão de school-classes/show) --}}
        <x-card class="flex flex-col gap-regular">
            <div class="flex gap-regular">
                <div class="flex items-center">
                    <div
                        class="flex size-16 items-center justify-center rounded-small p-regular"
                        style="
                            background-color: var(--color-school-class-discipline-bg);
                            color: var(--color-school-class-discipline);
                        "
                    >
                        <x-dynamic-component
                            :component="'lucide-' . $disciplineIcon"
                            class="size-8"
                        />
                    </div>
                </div>
                <div class="flex flex-1 flex-col">
                    <h2 class="text-2xl font-semibold">{{ $activity->title }}</h2>
                    <h2 class="flex-1 text-xl font-medium text-secondary">
                        {{ $classDiscipline->discipline->name }}
                    </h2>
                </div>
                @if ($canManage)
                    <div class="flex items-start gap-small">
                        <x-primary-link
                            :href="route('class.activities.edit', [$schoolClass, $activity])"
                            class="h-auto border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                        >
                            <x-lucide-square-pen />
                            Editar
                        </x-primary-link>
                        <x-primary-button
                            type="button"
                            data-action="{{ route('class.activities.destroy', [$schoolClass, $activity]) }}"
                            data-name="{{ $deleteName }}"
                            x-on:click="
                                contentDeleteAction = $el.dataset.action;
                                contentDeleteName = $el.dataset.name;
                                confirmContentDelete = true;
                            "
                            class="h-auto bg-danger text-text-white hover:bg-danger-hover"
                        >
                            <x-lucide-trash-2 />
                            Excluir
                        </x-primary-button>
                    </div>
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-small">
                <button
                    type="button"
                    @click="section = 'filesSection'"
                    class="flex items-center gap-smaller text-left text-sm/tight font-medium text-secondary hover:text-(--color-school-class-discipline)"
                >
                    <x-lucide-paperclip class="size-4" />
                    {{
                        trans_choice(
                            '{0} Sem arquivos|{1} :count arquivo|[2,*] :count arquivos',
                            $files->count(),
                        )
                    }}
                </button>
                <x-dot />
                <button
                    type="button"
                    @click="section = 'commentsSection'"
                    class="flex items-center gap-smaller text-left text-sm/tight font-medium text-secondary hover:text-(--color-school-class-discipline)"
                >
                    <x-lucide-message-square-text class="size-4" />
                    @if ($activity->comments_enabled)
                        {{
                            trans_choice(
                                '{0} Sem comentários|{1} :count comentário|[2,*] :count comentários',
                                $commentsCount,
                            )
                        }}
                    @else
                        Comentários desabilitados
                    @endif
                </button>
                <x-dot />
                <button
                    type="button"
                    @click="section = 'situationSection'"
                    class="flex items-center gap-smaller text-left text-sm/tight font-medium text-secondary hover:text-(--color-school-class-discipline)"
                >
                    <x-lucide-calendar-clock class="size-4" />
                    {{
                        $deadline
                            ? 'Entrega até ' . $deadline->format('d/m/Y') . ' às ' . $deadline->format('H\hi')
                            : 'Sem data de entrega'
                    }}
                </button>
            </div>
        </x-card>

        {{-- Abas + seções --}}
        <x-card class="flex flex-col gap-regular">
            <div
                class="flex gap-regular *:flex *:flex-1 *:gap-small *:rounded-t-regular *:border-b-4 *:p-regular *:text-center *:font-semibold *:uppercase *:hover:bg-bg-tertiary-hover"
            >
                @foreach ($tabs as $id => $tab)
                    <button
                        type="button"
                        x-data="{ id: '{{ $id }}' }"
                        @click="section = id"
                        :class="section == id
                            ? 'border-b-(--color-school-class-discipline) text-text'
                            : 'border-b-border text-secondary'"
                        class="transition-colors duration-200"
                    >
                        <x-dynamic-component
                            :component="'lucide-' . $tab['icon']"
                            x-bind:class="
                                section == id
                                    ? 'text-(--color-school-class-discipline)'
                                    : 'text-secondary'
                            "
                            class="transition-colors duration-200"
                        />
                        {{ $tab['label'] }}
                    </button>
                @endforeach
            </div>

            {{-- Situação --}}
            <div
                id="situationSection"
                x-show="section == 'situationSection'"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="flex flex-col gap-regular"
            >
                <h2 class="text-lg font-semibold">
                    Situação da {{ $isMaterial ? 'Publicação' : 'Atividade' }}
                </h2>

                <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-regular">
                    <x-class-content.detail label="Situação" :icon="$status['icon']">
                        {{ $status['label'] }}
                        <x-dot />
                        {{ $status['detail'] }}
                    </x-class-content.detail>

                    @if ($deadline)
                        <x-class-content.detail label="Entrega até" icon="calendar-clock">
                            {{ $deadline->format('d/m/Y') }}
                            <x-dot />
                            {{ $deadline->format('H\hi') }}
                        </x-class-content.detail>
                    @endif

                    <x-class-content.detail label="Postada em" icon="clock">
                        {{
                            $activity->created_at->format(
                                'd/m/Y',
                            )
                        }}
                        <x-dot />
                        {{
                            $activity->created_at->format(
                                'H\hi',
                            )
                        }}
                    </x-class-content.detail>

                    <x-class-content.detail label="Autor" icon="user">
                        <x-class-content.person :user="$activity->author" />
                    </x-class-content.detail>

                    <x-class-content.detail label="Disciplina" icon="book-marked">
                        {{ $classDiscipline->discipline->name }}
                    </x-class-content.detail>

                    <x-class-content.detail label="Destinada a" icon="users">
                        {{
                            $activity->side?->name ??
                                'Todos os alunos'
                        }}
                    </x-class-content.detail>

                    <x-class-content.detail label="Comentários" icon="message-square-text">
                        {{
                            $activity->comments_enabled
                                ? 'Habilitados'
                                : 'Desabilitados'
                        }}
                    </x-class-content.detail>
                </div>

                <div class="flex flex-col gap-smaller">
                    <x-secondary-text>Descrição</x-secondary-text>
                    <div class="rounded-regular border border-border bg-bg-primary p-regular">
                        @if ($activity->description)
                            <p class="whitespace-pre-line text-text">{{ $activity->description }}</p>
                        @else
                            <p class="text-secondary">Sem descrição.</p>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Arquivos (mesmo visual da lista de disciplinas, sem ações nem expansão) --}}
            <x-class-content.section id="filesSection" :items="$filesSearch">
                <x-class-content.toolbar
                    title="Arquivos da Atividade"
                    icon="file-search-corner"
                    search-id="file-search"
                    placeholder="Pesquisar Arquivo (Nome)"
                />

                <x-class-content.pagination
                    color="--color-school-class-discipline"
                    label="Arquivos"
                    empty-text="Nenhum arquivo"
                />

                <x-class-content.list
                    columns="grid-cols-[auto_1fr_auto_auto]"
                    :headers="['', 'Arquivo', 'Tamanho', '']"
                    empty="Nenhum arquivo anexado."
                    no-results="Nenhum arquivo encontrado com os termos pesquisados."
                >
                    @foreach ($files as $file)
                        <x-class-content.list-row :index="$loop->index" :expand-column="false">
                            <x-class-content.icon-box icon="file-text" :color="$disciplineColor" />

                            <x-class-content.cell
                                :href="route('class.activities.files.download', $file)"
                            >
                                {{ $file->original_name }}
                                <x-slot name="secondary">
                                    {{
                                        strtoupper(
                                            pathinfo($file->original_name, PATHINFO_EXTENSION),
                                        ) ?:
                                            'Arquivo'
                                    }}
                                </x-slot>
                            </x-class-content.cell>

                            <x-class-content.cell class="text-secondary">
                                {{ $formatSize($file->size) }}
                            </x-class-content.cell>
                        </x-class-content.list-row>
                    @endforeach
                </x-class-content.list>
            </x-class-content.section>

            {{-- Comentários (a área ainda não existe; a seção já está pronta) --}}
            <div
                id="commentsSection"
                x-show="section == 'commentsSection'"
                x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 scale-95"
                x-transition:enter-end="opacity-100 scale-100"
                class="flex flex-col gap-regular"
            >
                <h2 class="text-lg font-semibold">Comentários da Atividade</h2>

                <div
                    class="flex items-center gap-regular rounded-regular border border-border p-smaller"
                >
                    <x-class-content.icon-box
                        icon="message-square-text"
                        :color="$disciplineColor"
                    />
                    <p class="p-regular text-secondary">
                        {{
                            $activity->comments_enabled
                                ? 'Nenhum comentário ainda. A área de comentários será liberada em breve.'
                                : 'Os comentários estão desabilitados nesta atividade.'
                        }}
                    </p>
                </div>
            </div>
        </x-card>
    </div>
</x-class-content.page>
