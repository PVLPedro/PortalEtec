@props(['title', 'description' => null, 'danger' => false])

{{-- Bloco de formulário em card: título + descrição + conteúdo. --}}
<x-card class="flex flex-col gap-regular">
    <div class="flex flex-col gap-smaller">
        <h3 @class(['text-lg font-semibold', 'text-danger' => $danger])>{{ $title }}</h3>
        @if ($description)
            <x-secondary-text>{{ $description }}</x-secondary-text>
        @endif
    </div>

    {{ $slot }}
</x-card>
