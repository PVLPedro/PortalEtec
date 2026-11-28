<x-auth-card>
    <p class="text-center font-medium {{ $generalTextClass ?? '' }}">Primeiro acesso</p>

    <div class="flex w-full flex-col gap-regular *:flex-1">
        <x-form-text>
            Etapa 2 de 2: defina a sua nova senha
            <x-lucide-key />
        </x-form-text>
    </div>

    @auth
        <div
            class="flex w-full flex-col gap-small rounded-small border border-border bg-bg-primary p-small"
        >
            <p class="text-sm font-medium">Seu identificador no Portal Etec</p>
            <p class="flex flex-wrap items-center gap-1.5 font-mono">
                <span>{{ Auth::user()->name }}</span>
                @if (Auth::user()->formattedIdentifier)
                    <span
                        class="rounded bg-bg-secondary px-1.5 py-0.5 text-xs text-secondary"
                        >{{ Auth::user()->formattedIdentifier }}</span
                    >
                @endif
            </p>
            <p class="text-xs text-secondary">Nome e identificador gerados automaticamente a partir do e-mail confirmado.</p>
        </div>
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
