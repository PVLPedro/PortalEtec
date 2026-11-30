<x-auth-card>
    <x-form-title class="{{ $generalTextClass ?? ''  }}">{{ $title }}</x-form-title>

    @if ($step)
        <div class="w-full space-y-small *:w-full">
            <x-form-text>
                {{ $step }}
                <x-lucide-shield-check />
            </x-form-text>
        </div>
    @endif

    @if ($state === 'active')
        <x-secondary-text class="text-center">{{ $intro }}</x-secondary-text>

        @if ($changeRoute)
            <form method="POST" action="{{ route($changeRoute) }}" class="w-full *:w-full">
                @csrf

                <x-form-link> Usar outro e-mail </x-form-link>
            </form>
        @endif

        <x-form-info>
            <x-slot name="primary">
                Email:
            </x-slot>
            {{ $email }}
        </x-form-info>

        <form
            method="POST"
            action="{{ route($confirmRoute) }}"
            class="w-full space-y-large *:w-full"
        >
            @csrf

            <div class="space-y-small">
                <x-form-title class="{{ $generalTextClass ?? ''  }}">
                    Código de 6 dígitos
                </x-form-title>
                <x-code-input :invalid="$errors->has('code')" required autofocus />
                <x-input-error :messages="$errors->get('code')" />
            </div>

            <x-accent-button>
                <x-lucide-check />
                Confirmar
            </x-accent-button>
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

            <x-form-link
                x-bind:disabled="left > 0"
                class="border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
            >
                <x-lucide-refresh-cw />
                <span x-show="left > 0" x-text="'Reenviar código em ' + left + 's'"></span>
                <span x-show="left <= 0">Reenviar código</span>
            </x-form-link>
        </form>
    @elseif ($state === 'none')
        <x-secondary-text class="text-center"> {{ $introNone }} </x-secondary-text>

        <form method="POST" action="{{ route($sendRoute) }}" class="w-full *:w-full">
            @csrf

            <x-input-error :messages="$errors->get('code')" />

            <div class="w-full *:w-full">
                <x-form-link>
                    <x-lucide-send />
                    Enviar código
                </x-form-link>
            </div>
        </form>
    @else
        <x-secondary-text class="text-center">
            Esta tentativa foi cancelada pelo titular do e-mail. Saia e faça login novamente para
            receber um novo código.
        </x-secondary-text>
    @endif

    <form method="POST" action="{{ route('logout') }}" class="w-full *:w-full">
        @csrf

        <x-primary-button
            class="border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
        >
            <x-lucide-log-out />
            Sair
        </x-primary-button>
    </form>
</x-auth-card>
