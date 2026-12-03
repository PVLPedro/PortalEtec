@props ([
    'activity' => null,
    'schoolClass',
    'label',
    'icon' => 'notebook',
    'empty' => 'Nenhuma atividade por aqui.'
])

{{-- Título = nome da atividade, subtítulo = tipo do card ("Última atividade postada" etc.). Abre a atividade. --}}
@if ($activity)
    @php
        $classDiscipline = $activity->schoolClassDiscipline;
    @endphp

    <x-class-content.card
        :title="$activity->title"
        :href="route('class.activities.show', [$schoolClass, $activity])"
        :icon="$classDiscipline->discipline->icon?->code ?? $schoolClass->icon->code"
        {{ $attributes }}
    >
        <span class="text-secondary">{{ $label }}</span>

        <x-slot
            name="details"
            class="col-span-2 flex flex-col flex-wrap items-center gap-smaller text-sm text-secondary *:w-full"
        >
            <x-class-content.chip icon="book-marked">
                {{ $classDiscipline->discipline->name }}
            </x-class-content.chip>

            <x-class-content.chip icon="user">
                Postada por
                <x-class-content.person :user="$activity->author" />
            </x-class-content.chip>

            <x-class-content.chip icon="calendar-clock">
                @if ($activity->deadline)
                    <x-dashboard.deadline :deadline="$activity->deadline" />
                @else
                    Sem data de entrega
                @endif
            </x-class-content.chip>
        </x-slot>
    </x-class-content.card>
@else
    <x-class-content.card
        :title="$empty"
        :icon="$icon"
        {{ $attributes }}
        class="col-[2/-1] flex flex-wrap items-center gap-smaller text-sm text-secondary"
    >
        <span class="text-secondary">{{ $label }}</span>
    </x-class-content.card>
@endif
