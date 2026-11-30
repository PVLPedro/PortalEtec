<x-auth-card>
    <p class="text-center font-medium {{ $generalTextClass ?? '' }}">Primeiro acesso</p>

    <div class="flex w-full flex-col gap-regular *:flex-1">
        <x-form-text>
            Etapa 1 de 2: Cadastre o seu e-mail institucional
            <x-lucide-mail />
        </x-form-text>
    </div>

    <x-form-info>
        <x-slot name="primary">
            Seu RM:
        </x-slot>
        {{
            Auth::user()->etecs->first()?->pivot
                ->rm
        }}
    </x-form-info>

    @if ($cancelled)
        <x-form-text>
            <x-lucide-exclamation />
            A confirmação do e-mail anterior foi cancelada. Informe o e-mail novamente.
        </x-form-text>
    @endif

    <form
        method="POST"
        action="{{ route('first-access.email.store') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <x-email-input domain="student" />

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-send />
                Enviar código
            </x-accent-button>
        </div>
    </form>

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
