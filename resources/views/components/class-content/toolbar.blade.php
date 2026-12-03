@props ([
    'title',
    'icon',
    'searchId',
    'placeholder',
    'create' => null,
    'clear' => true,
    'model' => 'search' // Opcional: permite mudar o x-model pai se precisar
])

<div class="flex items-center gap-regular">
    <h2 class="flex-1 text-lg font-semibold">{{ $title }}</h2>
</div>

<div class="flex items-center gap-regular">
    <div class="flex-1">
        <label for="{{ $searchId }}" class="sr-only">{{ $placeholder }}</label>

        <x-text-input
            id="{{ $searchId }}"
            type="text"
            placeholder="{{ $placeholder }}"
            x-model="{{ $model }}"
            @keydown.enter.prevent
        >
            <x-slot name="icon">
                <x-dynamic-component :component="'lucide-' . $icon" />
            </x-slot>

            @if ($clear)
                <x-slot
                    name="clear"
                    type="button"
                    x-show="{{ $model }}.length > 0"
                    x-cloak
                    @click="{{ $model }} = ''; $nextTick(() => document.getElementById('{{ $searchId }}').focus())"
                >
                    <x-lucide-x />
                </x-slot>
            @endif
        </x-text-input>
    </div>

    <div class="flex shrink-0 items-center gap-regular">
        {{ $slot }}

        @if ($create)
            <x-primary-link
                :href="$create['href']"
                class="shrink-0 border-2 border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
            >
                <x-dynamic-component :component="'lucide-' . $create['icon']" />
                <span>{{ $create['label'] }}</span>
            </x-primary-link>
        @endif
    </div>
</div>
