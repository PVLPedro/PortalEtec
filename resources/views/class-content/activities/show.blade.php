@php
    $disciplineColor = $activity->schoolClassDiscipline->color->code;
@endphp

<x-class-content.page
    :school-class="$schoolClass"
    section="atividades"
    :title="$activity->isMaterial() ? 'Material de Apoio' : 'Atividade'"
>
    <div class="flex gap-regular">
        <div class="flex items-center">
            <div
                class="flex size-16 items-center justify-center rounded-small p-regular"
                style="background-color: var(--color-{{ $disciplineColor }}-bg); color: var(--color-{{ $disciplineColor }})"
            >
                <x-dynamic-component
                    :component="
                        'lucide-' .
        ($activity->schoolClassDiscipline->discipline->icon?->code ?? $schoolClass->icon->code)
                    "
                    class="size-8"
                />
            </div>
        </div>
        <div class="flex flex-1 flex-col">
            <h2 class="text-2xl font-semibold">{{ $activity->title }}</h2>
            <span
                class="flex flex-wrap items-center gap-smaller text-xl font-medium text-secondary"
            >
                <span>{{
                    $activity->schoolClassDiscipline->discipline
                        ->name
                }}</span>
                <x-dot />
                <span>{{
                    $activity->author?->name ??
                        'Autor removido'
                }}</span>
                <x-dot />
                <span>{{
                    $activity->created_at->format(
                        'd/m/Y H:i',
                    )
                }}</span>
            </span>
        </div>
        @if ($canManage)
            <div class="flex items-start gap-small">
                <x-primary-link
                    :href="route('class.activities.edit', [$schoolClass, $activity])"
                    class="h-auto bg-bg-primary text-text hover:bg-bg-primary-hover"
                >
                    <x-lucide-square-pen />
                    Editar
                </x-primary-link>
                <x-primary-button
                    type="button"
                    data-action="{{ route('class.activities.destroy', [$schoolClass, $activity]) }}"
                    data-name="{{ ($activity->isMaterial() ? 'o material ' : 'a atividade ') . $activity->title }}"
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

    @if ($activity->deadline || $activity->side)
        <div class="flex flex-wrap items-center gap-smaller text-sm text-secondary">
            @if ($activity->deadline)
                <span class="flex items-center gap-smaller font-semibold text-text">
                    <x-lucide-clock class="size-4" />
                    Entrega até {{ $activity->deadline->format('d/m/Y H:i') }}
                </span>
            @endif

            @if ($activity->side)
                <x-tag>{{ $activity->side->name }}</x-tag>
            @endif
        </div>
    @endif

    @if ($activity->description)
        <p class="whitespace-pre-line text-text">{{ $activity->description }}</p>
    @endif

    <div class="flex flex-col gap-regular">
        <h3 class="text-lg font-semibold">Arquivos</h3>
        <div class="grid grid-cols-[repeat(auto-fit,minmax(350px,1fr))] gap-regular">
            @forelse ($activity->files as $file)
                <x-class-content.card
                    :title="$file->original_name"
                    :href="route('class.activities.files.download', $file)"
                    icon="file-text"
                    :color="$disciplineColor"
                >
                    <span>{{ number_format($file->size / 1024, 0, ',', '.') }} KB</span>
                </x-class-content.card>
            @empty
                <p class="col-span-full text-secondary">Nenhum arquivo anexado.</p>
            @endforelse
        </div>
    </div>

    <div class="flex flex-col gap-regular">
        <h3 class="text-lg font-semibold">Comentários</h3>
        <p class="text-secondary">
            {{
                $activity->comments_enabled
                    ? 'Comentários habilitados. A área de comentários será liberada em breve.'
                    : 'Os comentários estão desabilitados nesta atividade.'
            }}
        </p>
    </div>
</x-class-content.page>
