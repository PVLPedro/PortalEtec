@props (['title', 'href' => null, 'label' => 'Ver todas', 'info' => null])

<div class="flex items-center gap-regular">
    <h3 class="text-lg font-semibold">{{ $title }}</h3>

    @if ($href)
        <x-form-link :href="$href">
            {{ $label }}
            <x-slot name="icon">
                <x-lucide-square-arrow-out-up-right class="size-4 stroke-3" />
            </x-slot>
        </x-form-link>
    @endif

    @if ($info)
        <x-form-text> {{ $info }} </x-form-text>
    @endif

    <span class="h-px flex-1 bg-border" aria-hidden="true"></span>
</div>
