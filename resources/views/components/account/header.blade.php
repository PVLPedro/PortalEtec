@props(['user'])

{{-- Cabeçalho no mesmo padrão de school-classes/show: avatar + nome (#identificador) + subtítulo (slot). --}}
<x-card class="flex items-center gap-regular">
    <x-avatar :name="$user->name" class="size-16! text-xl" />

    <div class="flex min-w-0 flex-1 flex-col">
        <h2 class="text-2xl font-semibold">
            <x-class-content.person :user="$user" />
        </h2>
        <p class="flex flex-wrap items-center gap-small text-xl font-medium text-secondary">
            {{ $slot }}
        </p>
    </div>
</x-card>
