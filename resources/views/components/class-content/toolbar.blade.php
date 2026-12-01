@props (['title', 'icon', 'searchId', 'placeholder', 'create' => null])

{{--
    Título + busca + controles extras (slot) + botão de criar.
    $create: ['href' => ..., 'label' => ..., 'icon' => ...] ou null para esconder o botão.
--}}
<div class="flex items-center gap-regular">
    <h2 class="flex-1 text-lg font-semibold">{{ $title }}</h2>
</div>
<div class="flex items-center gap-regular">
    <div
        class="flex flex-1 items-center justify-start gap-small rounded-small border-2 border-border bg-bg-secondary p-small text-base text-text"
    >
        <label for="{{ $searchId }}">
            <x-dynamic-component :component="'lucide-' . $icon" />
        </label>
        <input
            id="{{ $searchId }}"
            type="text"
            placeholder="{{ $placeholder }}"
            class="flex-1 border-b-2 border-b-transparent text-text outline-0 placeholder:text-secondary focus:border-b-(--color-school-class)"
            x-model="search"
            @keydown.enter.prevent
        />
    </div>

    {{ $slot }}

    @if ($create)
        <x-primary-link
            :href="$create['href']"
            class="border-2 border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
        >
            <x-dynamic-component :component="'lucide-' . $create['icon']" />
            <span>{{ $create['label'] }}</span>
        </x-primary-link>
    @endif
</div>
