@props (['schoolClass', 'section', 'title', 'actions' => null, 'card' => true])

<x-app-layout>
    <style>
        :root {
            --color-school-class: var(--color-{{ $schoolClass->color->code }});
            --color-school-class-bg: var(--color-{{ $schoolClass->color->code }}-bg);
        }
    </style>
    <div
        x-data="{
            confirmContentDelete: false,
            contentDeleteAction: '',
            contentDeleteName: '',
        }"
        class="flex size-full flex-col gap-regular *:w-full"
    >
        <div class="flex items-center gap-regular">
            <x-back-link :href="route('school-class.show', [$schoolClass, 'secao' => $section])" />
            <h2 class="flex-1 text-xl font-semibold">{{ $title }}</h2>
            <span class="flex flex-1 items-center justify-end gap-small">
                @if ($actions)
                    {{ $actions }}
                @endif
            </span>
        </div>

        @if (session('status'))
            <div class="rounded-small bg-accent-bg p-regular text-accent">
                {{ session('status') }}
            </div>
        @endif

        {{-- card=false: a view monta os próprios cards (ex.: activities.show) --}}
        @if ($card)
            <x-card class="flex flex-col gap-regular"> {{ $slot }} </x-card>
        @else
            {{ $slot }}
        @endif

        <x-class-content.delete-modal />
    </div>
</x-app-layout>
