<x-auth-card>
    <p class="text-center font-medium {{ $generalTextClass ?? '' }}">Primeiro acesso</p>

    <div class="flex w-full flex-col gap-regular *:flex-1">
        <x-form-text>
            Etapa 2 de 2: defina a sua nova senha
            <x-lucide-key />
        </x-form-text>
    </div>

    @auth
        <x-form-info>
            <x-slot name="primary">Seu identificador no Portal Etec:</x-slot>
            {{ Auth::user()->name }}
            @if (Auth::user()->formattedIdentifier)
                {{ Auth::user()->formattedIdentifier }}
            @endif            
        </x-form-info>
        <x-secondary-text>Nome e identificador gerados automaticamente a partir do e-mail confirmado.</x-secondary-text>
    @endauth

    <form
        method="POST"
        action="{{ route('first-access.password.store') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <div>
            <x-input-label for="password" value="Nova senha" />
            <x-password-input
                placeholder="Nova senha"
                autocomplete="new-password"
                required
                autofocus
            />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label for="password_confirmation" value="Confirmar nova senha" />
            <x-password-input
                id="password_confirmation"
                name="password_confirmation"
                placeholder="Repita a nova senha"
                autocomplete="new-password"
                required
            />
        </div>

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-check />
                Concluir
            </x-accent-button>
        </div>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="w-full *:w-full">
        @csrf

        <x-primary-button>
            <x-lucide-log-out />
            Sair
        </x-primary-button>
    </form>
</x-auth-card>
