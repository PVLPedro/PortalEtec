<x-auth-card>
    <p class="text-center font-medium {{ $generalTextClass ?? '' }}">{{ $title }}</p>

    @if ($step)
        <div class="flex w-full flex-col gap-regular *:flex-1">
            <x-form-text>
                {{ $step }}
                <x-lucide-shield-check />
            </x-form-text>
        </div>
    @endif

    @if ($state === 'active')
        <x-secondary-text class="text-center">{{ $intro }}</x-secondary-text>
        <div
            class="flex w-full items-center gap-regular rounded-small border-2 border-border bg-bg-primary p-regular"
        >
            <span class="text-sm font-semibold">Email:</span>
            <x-secondary-text> {{ $email }} </x-secondary-text>
        </div>

        <form
            method="POST"
            action="{{ route($confirmRoute) }}"
            class="flex w-full flex-col gap-large"
        >
            @csrf

            <div>
                <x-input-label for="code" value="Código de 6 dígitos" />
                <x-code-input :invalid="$errors->has('code')" required autofocus />
                <x-input-error :messages="$errors->get('code')" />
            </div>

            <div class="w-full *:w-full">
                <x-accent-button>
                    <x-lucide-check />
                    Confirmar
                </x-accent-button>
            </div>
        </form>

        <form
            method="POST"
            action="{{ route($sendRoute) }}"
            x-data="{ left: {{ (int) $secondsLeft }} }"
            x-init="
                setInterval(() => {
                    if (left > 0) left--;
                }, 1000)
            "
            class="w-full *:w-full"
        >
            @csrf

            <x-primary-button
                x-bind:disabled="left > 0"
                class="disabled:cursor-not-allowed disabled:opacity-60"
            >
                <x-lucide-refresh-cw />
                <span x-show="left > 0" x-text="'Reenviar código em ' + left + 's'"></span>
                <span x-show="left <= 0">Reenviar código</span>
            </x-primary-button>
        </form>
    @elseif ($state === 'none')
        <p class="text-center text-sm text-secondary">{{ $introNone }}</p>

        <form method="POST" action="{{ route($sendRoute) }}" class="flex w-full flex-col gap-large">
            @csrf

            <x-input-error :messages="$errors->get('code')" />

            <div class="w-full *:w-full">
                <x-accent-button>
                    <x-lucide-send />
                    Enviar código
                </x-accent-button>
            </div>
        </form>
    @else
        <p class="text-center text-sm text-secondary">Esta tentativa foi cancelada pelo titular do e-mail. Saia e faça login novamente para receber um novo código.</p>
    @endif

    <div class="flex w-full flex-col gap-regular">
        @if ($changeRoute)
            <form method="POST" action="{{ route($changeRoute) }}" class="w-full *:w-full">
                @csrf

                <x-primary-button>
                    <x-lucide-mail />
                    Usar outro e-mail
                </x-primary-button>
            </form>
        @endif

        <form method="POST" action="{{ route('logout') }}" class="w-full *:w-full">
            @csrf

            <x-primary-button>
                <x-lucide-log-out />
                Sair
            </x-primary-button>
        </form>
    </div>
</x-auth-card>
