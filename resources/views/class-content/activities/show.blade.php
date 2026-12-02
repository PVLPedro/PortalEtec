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

    $isStudent = auth()->user()->isStudent();
    $showSubmissionsTab = !$isMaterial && ($isStudent || $canManage);

    $tabs = [
        'situationSection' => ['label' => 'Situação', 'icon' => 'info'],
        'filesSection' => ['label' => 'Arquivos', 'icon' => 'paperclip'],
    ];

    if ($showSubmissionsTab) {
        $tabs['submissionsSection'] = [
            'label' => $isStudent ? 'Minha Entrega' : 'Entregas',
            'icon' => 'upload',
        ];
    }

    $tabs['commentsSection'] = ['label' => 'Comentários', 'icon' => 'message-square-text'];

    $defaultSection = 'situationSection';
    if ($errors->has('body')) {
        $defaultSection = 'commentsSection';
    } elseif ($errors->hasAny(['submission_text', 'files', 'files.*', 'grade', 'status', 'teacher_feedback'])) {
        $defaultSection = 'submissionsSection';
    } elseif (in_array(request('secao'), array_keys($tabs), true)) {
        $defaultSection = request('secao');
    }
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

    <div x-data="{ section: @js($defaultSection) }" class="contents">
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
                        @php
                            $isPdf = $file->isPdf();
                            $isImage = $file->isImage();
                            $isPreviewable = $file->isPreviewable();
                            $previewType = $isImage ? 'image' : 'pdf';
                            $downloadUrl = route('class.activities.files.download', $file);
                            $previewUrl = $isPreviewable ? route('class.activities.files.preview', $file) : null;
                        @endphp
                        <x-class-content.list-row
                            :index="$loop->index"
                            :expand-column="false"
                            :class="$isPreviewable ? 'cursor-pointer hover:bg-bg-primary/60 transition-colors' : ''"
                            x-on:click="{{ $isPreviewable ? '$dispatch(\'open-file\', { url: ' . \Illuminate\Support\Js::from($previewUrl) . ', downloadUrl: ' . \Illuminate\Support\Js::from($downloadUrl) . ', name: ' . \Illuminate\Support\Js::from($file->original_name) . ', type: ' . \Illuminate\Support\Js::from($previewType) . ' })' : '' }}"
                        >
                            <x-class-content.icon-box
                                :icon="$isImage ? 'image' : 'file-text'"
                                :color="$disciplineColor"
                            />

                            @if ($isPreviewable)
                                <x-class-content.cell
                                    href="#"
                                    x-on:click.prevent.stop="$dispatch('open-file', { url: @js($previewUrl), downloadUrl: @js($downloadUrl), name: @js($file->original_name), type: @js($previewType) })"
                                >
                                    {{ $file->original_name }}
                                    <x-slot name="secondary">
                                        {{ $isImage ? 'Imagem' : 'PDF' }}
                                    </x-slot>
                                </x-class-content.cell>
                            @else
                                <x-class-content.cell :href="$downloadUrl">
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
                            @endif

                            <x-class-content.cell class="text-secondary">
                                {{ $formatSize($file->size) }}
                            </x-class-content.cell>

                            <x-class-content.cell class="flex items-center justify-end gap-smaller">
                                @if ($isPreviewable)
                                    <button
                                        type="button"
                                        x-on:click.stop="$dispatch('open-file', { url: @js($previewUrl), downloadUrl: @js($downloadUrl), name: @js($file->original_name), type: @js($previewType) })"
                                        class="group/tooltip relative inline-flex items-center justify-center rounded-small border border-border bg-bg-primary p-smaller text-secondary hover:bg-bg-primary-hover hover:text-text"
                                        aria-label="Visualizar arquivo"
                                    >
                                        <x-lucide-eye class="size-4" />
                                        <x-tooltip>{{ $isImage ? 'Visualizar Imagem' : 'Visualizar PDF' }}</x-tooltip>
                                    </button>
                                @endif
                                <a
                                    href="{{ $downloadUrl }}"
                                    x-on:click.stop
                                    class="group/tooltip relative inline-flex items-center justify-center rounded-small border border-border bg-bg-primary p-smaller text-secondary hover:bg-bg-primary-hover hover:text-text"
                                    aria-label="Baixar arquivo"
                                >
                                    <x-lucide-download class="size-4" />
                                    <x-tooltip>Baixar</x-tooltip>
                                </a>
                            </x-class-content.cell>
                        </x-class-content.list-row>
                    @endforeach
                </x-class-content.list>
            </x-class-content.section>

            {{-- Entregas --}}
            @if ($showSubmissionsTab)
                <div
                    id="submissionsSection"
                    x-show="section == 'submissionsSection'"
                    x-cloak
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    class="flex flex-col gap-regular"
                >
                    @if ($isStudent)
                        @php
                            $currentStatus = $studentSubmission?->status?->description
                                ?? ($deadline && $deadline->isPast() ? 'Atrasada' : 'Pendente');
                            $isGraded = $currentStatus === 'Corrigida';
                        @endphp

                        <div class="flex flex-wrap items-center justify-between gap-small">
                            <h2 class="text-lg font-semibold">Minha Entrega</h2>
                            <span
                                class="rounded-small border px-small py-smaller text-sm font-semibold"
                                style="
                                    border-color: var(--color-school-class-discipline);
                                    background-color: var(--color-school-class-discipline-bg);
                                    color: var(--color-school-class-discipline);
                                "
                            >
                                {{ $currentStatus }}
                                @if ($studentSubmission?->posted)
                                    · {{ $studentSubmission->posted->format('d/m/Y H\hi') }}
                                @endif
                            </span>
                        </div>

                        @if ($isGraded || filled($studentSubmission?->grade) || filled($studentSubmission?->teacher_feedback))
                            <div class="flex flex-col gap-small rounded-regular border border-border bg-bg-primary p-regular">
                                <div class="flex flex-wrap items-center justify-between gap-small">
                                    <span class="text-sm font-semibold text-text">Avaliação do Professor</span>
                                    @if (filled($studentSubmission?->grade))
                                        <span class="rounded-small bg-accent/10 px-small py-smaller text-sm font-bold text-accent">
                                            Nota / Menção: {{ $studentSubmission->grade }}
                                        </span>
                                    @endif
                                </div>
                                @if (filled($studentSubmission?->teacher_feedback))
                                    <p class="whitespace-pre-line text-sm text-text">{{ $studentSubmission->teacher_feedback }}</p>
                                @else
                                    <p class="text-sm text-secondary">Sem observações adicionais.</p>
                                @endif
                            </div>
                        @endif

                        @if ($studentSubmission?->files?->isNotEmpty())
                            <div class="flex flex-col gap-smaller">
                                <x-secondary-text>Arquivos Enviados</x-secondary-text>
                                <div class="flex flex-col gap-smaller">
                                    @foreach ($studentSubmission->files as $subFile)
                                        @php
                                            $subIsImage = $subFile->isImage();
                                            $subIsPreviewable = $subFile->isPreviewable();
                                            $subPreviewType = $subIsImage ? 'image' : 'pdf';
                                            $subDownload = route('class.activities.submissions.files.download', $subFile);
                                            $subPreview = $subIsPreviewable ? route('class.activities.submissions.files.preview', $subFile) : null;
                                        @endphp
                                        <div
                                            @if ($subIsPreviewable)
                                                @click="$dispatch('open-file', { url: @js($subPreview), downloadUrl: @js($subDownload), name: @js($subFile->original_name), type: @js($subPreviewType) })"
                                                class="flex cursor-pointer items-center justify-between gap-small rounded-regular border border-border bg-bg-primary p-small transition-colors hover:bg-bg-primary-hover"
                                            @else
                                                class="flex items-center justify-between gap-small rounded-regular border border-border bg-bg-primary p-small"
                                            @endif
                                        >
                                            <div class="flex min-w-0 items-center gap-small">
                                                @if ($subIsImage)
                                                    <x-lucide-image class="size-4 shrink-0 text-secondary" />
                                                @else
                                                    <x-lucide-file-text class="size-4 shrink-0 text-secondary" />
                                                @endif
                                                <span class="truncate text-sm font-medium text-text">{{ $subFile->original_name }}</span>
                                                <span class="shrink-0 text-xs text-secondary">({{ $formatSize($subFile->size) }})</span>
                                            </div>
                                            <div class="flex shrink-0 items-center gap-smaller">
                                                @if ($subIsPreviewable)
                                                    <span class="inline-flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs font-medium text-text">
                                                        <x-lucide-eye class="size-3.5" />
                                                        Visualizar
                                                    </span>
                                                @endif
                                                <a
                                                    href="{{ $subDownload }}"
                                                    @click.stop
                                                    class="inline-flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs font-medium text-text hover:bg-bg-secondary-hover"
                                                >
                                                    <x-lucide-download class="size-3.5" />
                                                    Baixar
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        @if (! $isGraded)
                            <form
                                method="POST"
                                action="{{ route('class.activities.submit', [$schoolClass, $activity]) }}"
                                enctype="multipart/form-data"
                                class="flex flex-col gap-regular rounded-regular border border-border bg-bg-primary p-regular"
                            >
                                @csrf

                                <div class="flex flex-col gap-smaller">
                                    <x-input-label for="submission_text" value="Resposta / Observações (opcional se enviar arquivo)" />
                                    <textarea
                                        id="submission_text"
                                        name="submission_text"
                                        rows="4"
                                        class="w-full rounded-small border border-border bg-bg-secondary p-small text-text focus:border-accent focus:outline-none"
                                        placeholder="Escreva sua resposta ou observações para o professor..."
                                    >{{ old('submission_text', $studentSubmission?->submission_text) }}</textarea>
                                    <x-input-error :messages="$errors->get('submission_text')" />
                                </div>

                                @if ($studentSubmission?->files?->isNotEmpty())
                                    <div class="flex flex-col gap-smaller">
                                        <x-secondary-text>Marque os arquivos que deseja remover ao reenviar:</x-secondary-text>
                                        @foreach ($studentSubmission->files as $subFile)
                                            <label class="flex items-center gap-smaller text-sm text-text">
                                                <input
                                                    type="checkbox"
                                                    name="remove_files[]"
                                                    value="{{ $subFile->id }}"
                                                    class="rounded border-border"
                                                />
                                                <span>Remover {{ $subFile->original_name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="flex flex-col gap-smaller">
                                    <x-input-label for="submission_files" value="Anexar arquivos (máx. 10 arquivos, 20 MB cada)" />
                                    <input
                                        id="submission_files"
                                        name="files[]"
                                        type="file"
                                        multiple
                                        class="block w-full text-sm text-secondary file:mr-4 file:rounded-small file:border file:border-border file:bg-bg-secondary file:px-small file:py-smaller file:text-sm file:font-medium file:text-text hover:file:bg-bg-secondary-hover"
                                    />
                                    <x-input-error :messages="$errors->get('files')" />
                                    <x-input-error :messages="$errors->get('files.*')" />
                                </div>

                                <div class="flex justify-end">
                                    <x-primary-button
                                        type="submit"
                                        class="border-2 border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
                                    >
                                        <x-lucide-upload class="size-4" />
                                        {{ $studentSubmission ? 'Atualizar Entrega' : 'Entregar Atividade' }}
                                    </x-primary-button>
                                </div>
                            </form>
                        @endif
                    @elseif ($canManage)
                        @php
                            $totalEligible = $eligibleStudents->count();
                            $deliveredCount = $eligibleStudents->filter(function ($st) use ($submissions) {
                                $s = $submissions->get($st->id)?->status?->description;
                                return in_array($s, ['Entregue', 'Atrasada', 'Corrigida'], true);
                            })->count();
                            $gradedCount = $eligibleStudents->filter(
                                fn ($st) => $submissions->get($st->id)?->status?->description === 'Corrigida',
                            )->count();
                        @endphp

                        <div class="flex flex-wrap items-center justify-between gap-small">
                            <h2 class="text-lg font-semibold">Entregas dos Alunos</h2>
                            <div class="flex flex-wrap items-center gap-small text-sm text-secondary">
                                <span>{{ $deliveredCount }}/{{ $totalEligible }} entregues</span>
                                <x-dot />
                                <span>{{ $gradedCount }} corrigidas</span>
                            </div>
                        </div>

                        @if ($eligibleStudents->isEmpty())
                            <div class="flex items-center gap-regular rounded-regular border border-border p-smaller">
                                <x-class-content.icon-box icon="users" :color="$disciplineColor" />
                                <p class="p-regular text-secondary">Nenhum aluno elegível encontrado nesta turma.</p>
                            </div>
                        @else
                            <div class="flex flex-col gap-small">
                                @foreach ($eligibleStudents as $student)
                                    @php
                                        $sub = $submissions->get($student->id);
                                        $subStatus = $sub?->status?->description
                                            ?? ($deadline && $deadline->isPast() ? 'Atrasada' : 'Pendente');
                                    @endphp
                                    <div
                                        x-data="{ openGrade: false }"
                                        class="flex flex-col gap-small rounded-regular border border-border bg-bg-primary p-regular"
                                    >
                                        <div class="flex flex-wrap items-center justify-between gap-small">
                                            <div class="flex items-center gap-small">
                                                <x-class-content.person :user="$student->user" />
                                                <span class="text-xs text-secondary">RM {{ $student->rm }}</span>
                                                @if ($student->side)
                                                    <span class="rounded-small border border-border px-smaller py-0.5 text-xs text-secondary">
                                                        {{ $student->side->name }}
                                                    </span>
                                                @endif
                                            </div>

                                            <div class="flex flex-wrap items-center gap-small">
                                                @if (filled($sub?->grade))
                                                    <span class="rounded-small bg-accent/10 px-small py-smaller text-xs font-bold text-accent">
                                                        {{ $sub->grade }}
                                                    </span>
                                                @endif
                                                <span class="rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs font-semibold text-text">
                                                    {{ $subStatus }}
                                                </span>
                                                @if ($sub?->posted)
                                                    <span class="text-xs text-secondary">
                                                        {{ $sub->posted->format('d/m/Y H\hi') }}
                                                    </span>
                                                @endif
                                                <button
                                                    type="button"
                                                    @click="openGrade = !openGrade"
                                                    class="inline-flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs font-medium text-text hover:bg-bg-secondary-hover"
                                                >
                                                    <x-lucide-square-pen class="size-3.5" />
                                                    Avaliar
                                                </button>
                                            </div>
                                        </div>

                                        @if (filled($sub?->submission_text))
                                            <div class="rounded-small border border-border bg-bg-secondary p-small">
                                                <p class="whitespace-pre-line text-sm text-text">{{ $sub->submission_text }}</p>
                                            </div>
                                        @endif

                                        @if ($sub?->files?->isNotEmpty())
                                            <div class="flex flex-wrap gap-smaller">
                                                @foreach ($sub->files as $subFile)
                                                    @php
                                                        $subIsImage = $subFile->isImage();
                                                        $subIsPreviewable = $subFile->isPreviewable();
                                                        $subPreviewType = $subIsImage ? 'image' : 'pdf';
                                                        $subDownload = route('class.activities.submissions.files.download', $subFile);
                                                        $subPreview = $subIsPreviewable ? route('class.activities.submissions.files.preview', $subFile) : null;
                                                    @endphp
                                                    <div
                                                        @if ($subIsPreviewable)
                                                            @click="$dispatch('open-file', { url: @js($subPreview), downloadUrl: @js($subDownload), name: @js($subFile->original_name), type: @js($subPreviewType) })"
                                                            class="flex cursor-pointer items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs transition-colors hover:bg-bg-secondary-hover"
                                                        @else
                                                            class="flex items-center gap-smaller rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs"
                                                        @endif
                                                    >
                                                        @if ($subIsImage)
                                                            <x-lucide-image class="size-3.5 text-secondary" />
                                                        @else
                                                            <x-lucide-file-text class="size-3.5 text-secondary" />
                                                        @endif
                                                        <span class="max-w-48 truncate font-medium text-text">{{ $subFile->original_name }}</span>
                                                        @if ($subIsPreviewable)
                                                            <span class="text-accent">Visualizar</span>
                                                        @endif
                                                        <a
                                                            href="{{ $subDownload }}"
                                                            @click.stop
                                                            class="text-secondary hover:text-text"
                                                            title="Baixar"
                                                        >
                                                            <x-lucide-download class="size-3.5" />
                                                        </a>
                                                    </div>
                                                @endforeach
                                            </div>
                                        @endif

                                        <form
                                            x-show="openGrade"
                                            x-cloak
                                            method="POST"
                                            action="{{ route('class.activities.submissions.grade', [$schoolClass, $activity, $student]) }}"
                                            class="mt-smaller flex flex-col gap-small border-t border-border pt-small"
                                        >
                                            @csrf
                                            @method('PUT')

                                            <div class="grid grid-cols-1 gap-small sm:grid-cols-2">
                                                <div class="flex flex-col gap-smaller">
                                                    <x-input-label :for="'status_' . $student->id" value="Situação" />
                                                    <select
                                                        id="status_{{ $student->id }}"
                                                        name="status"
                                                        class="rounded-small border border-border bg-bg-secondary p-small text-sm text-text"
                                                    >
                                                        @foreach (['Corrigida', 'Entregue', 'Atrasada', 'Pendente'] as $opt)
                                                            <option
                                                                value="{{ $opt }}"
                                                                @selected(($sub?->status?->description ?? 'Corrigida') === $opt)
                                                            >
                                                                {{ $opt }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>

                                                <div class="flex flex-col gap-smaller">
                                                    <x-input-label :for="'grade_' . $student->id" value="Nota / Menção" />
                                                    <x-text-input
                                                        id="grade_{{ $student->id }}"
                                                        name="grade"
                                                        type="text"
                                                        maxlength="20"
                                                        class="w-full text-sm"
                                                        :value="$sub?->grade"
                                                        placeholder="Ex: MB, B, 9.5"
                                                    />
                                                </div>
                                            </div>

                                            <div class="flex flex-col gap-smaller">
                                                <x-input-label :for="'feedback_' . $student->id" value="Feedback / Observações" />
                                                <textarea
                                                    id="feedback_{{ $student->id }}"
                                                    name="teacher_feedback"
                                                    rows="2"
                                                    class="w-full rounded-small border border-border bg-bg-secondary p-small text-sm text-text"
                                                    placeholder="Comentário para o aluno..."
                                                >{{ $sub?->teacher_feedback }}</textarea>
                                            </div>

                                            <div class="flex justify-end gap-smaller">
                                                <button
                                                    type="button"
                                                    @click="openGrade = false"
                                                    class="rounded-small border border-border bg-bg-secondary px-small py-smaller text-xs font-medium text-text hover:bg-bg-secondary-hover"
                                                >
                                                    Cancelar
                                                </button>
                                                <x-primary-button
                                                    type="submit"
                                                    class="border-2 border-accent-hover bg-accent text-xs text-text-white hover:bg-accent-hover"
                                                >
                                                    Salvar Avaliação
                                                </x-primary-button>
                                            </div>
                                        </form>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif
                </div>
            @endif

            {{-- Comentários --}}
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

                @if ($activity->comments_enabled)
                    <form
                        method="POST"
                        action="{{ route('class.activities.comments.store', [$schoolClass, $activity]) }}"
                        class="flex flex-col gap-small rounded-regular border border-border bg-bg-primary p-regular"
                    >
                        @csrf
                        <x-input-label for="comment_body" value="Adicionar comentário" />
                        <textarea
                            id="comment_body"
                            name="body"
                            rows="3"
                            required
                            maxlength="2000"
                            class="w-full rounded-small border border-border bg-bg-secondary p-small text-text focus:border-accent focus:outline-none"
                            placeholder="Escreva uma dúvida ou comentário sobre esta atividade..."
                        >{{ old('body') }}</textarea>
                        <x-input-error :messages="$errors->get('body')" />
                        <div class="flex justify-end">
                            <x-primary-button
                                type="submit"
                                class="border-2 border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
                            >
                                <x-lucide-send class="size-4" />
                                Enviar Comentário
                            </x-primary-button>
                        </div>
                    </form>
                @else
                    <div class="flex items-center gap-regular rounded-regular border border-border p-smaller">
                        <x-class-content.icon-box icon="message-square-off" :color="$disciplineColor" />
                        <p class="p-regular text-secondary">
                            Os comentários estão desabilitados nesta atividade.
                        </p>
                    </div>
                @endif

                @if ($activity->comments->isEmpty())
                    @if ($activity->comments_enabled)
                        <div class="flex items-center gap-regular rounded-regular border border-border p-smaller">
                            <x-class-content.icon-box icon="message-square-text" :color="$disciplineColor" />
                            <p class="p-regular text-secondary">Nenhum comentário ainda. Seja o primeiro a comentar!</p>
                        </div>
                    @endif
                @else
                    <div class="flex flex-col gap-small">
                        @foreach ($activity->comments as $comment)
                            <div class="flex flex-col gap-smaller rounded-regular border border-border bg-bg-primary p-regular">
                                <div class="flex items-center justify-between gap-small">
                                    <div class="flex items-center gap-small">
                                        @if ($comment->user)
                                            <x-class-content.person :user="$comment->user" />
                                        @else
                                            <span class="text-sm font-medium text-secondary">Usuário removido</span>
                                        @endif
                                        <x-dot />
                                        <span class="text-xs text-secondary" title="{{ $comment->created_at->format('d/m/Y H:i') }}">
                                            {{ $comment->created_at->locale('pt_BR')->diffForHumans() }}
                                        </span>
                                    </div>

                                    @if ((int) $comment->user_id === (int) auth()->id() || $canManage)
                                        <form
                                            method="POST"
                                            action="{{ route('class.activities.comments.destroy', [$schoolClass, $activity, $comment]) }}"
                                            onsubmit="return confirm('Deseja remover este comentário?');"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="rounded-small p-smaller text-secondary hover:bg-bg-secondary-hover hover:text-danger"
                                                title="Remover comentário"
                                            >
                                                <x-lucide-trash-2 class="size-4" />
                                            </button>
                                        </form>
                                    @endif
                                </div>

                                <p class="whitespace-pre-line text-sm text-text">{{ $comment->body }}</p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </x-card>
    </div>

    <x-pdf-viewer-modal />
</x-class-content.page>
