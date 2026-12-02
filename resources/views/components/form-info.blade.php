@props (['displayType' => 'default', 'primary' => null, 'secondary' => null])

@if ($displayType == 'default')
    <div
        class="flex w-full items-center gap-regular rounded-small border-2 border-border bg-bg-primary p-small {{ $primary ? '' : 'px-large' }}"
    >
        @if ($primary)
            <span class="text-sm font-semibold text-text"> {{ $primary }} </span>
        @endif
        <x-secondary-text> {{ $slot }} </x-secondary-text>
    </div>

@elseif ($displayType == 'email')
    <button
        type="button"
        x-on:click="complete()"
        :disabled="!suggestion"
        class="flex w-full items-center justify-between gap-regular rounded-small border-2 border-border bg-bg-primary p-regular outline-0 focus-visible:border-accent enabled:cursor-pointer enabled:hover:bg-bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
    >
        <x-secondary-text class="min-w-0 truncate">
            <span x-text="suggestion ?? (local ? email : 'Sugestão de email')"></span>
        </x-secondary-text>
        <span class="text-sm font-semibold">Autocompletar</span>
    </button>

@elseif ($displayType == 'id')

@endif
