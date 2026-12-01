@props(['schoolClass', 'section', 'title'])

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
        </div>

        @if (session('status'))
            <div class="rounded-small bg-accent-bg p-regular text-accent">{{ session('status') }}</div>
        @endif

        <x-card class="flex flex-col gap-regular">
            {{ $slot }}
        </x-card>

        <x-class-content.delete-modal />
    </div>
</x-app-layout>
