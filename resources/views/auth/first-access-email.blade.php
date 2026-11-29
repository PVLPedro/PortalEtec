<x-auth-card>
    <p class="text-center font-medium {{ $generalTextClass ?? '' }}">Primeiro acesso</p>

    <div class="flex w-full flex-col gap-regular *:flex-1">
        <x-form-text>
            Etapa 1 de 2: Cadastre o seu e-mail institucional {{ Auth::user()->etecs->first()?->pivot->rm }}
            <x-lucide-mail />
        </x-form-text>
    </div>

    @if ($cancelled)
        <p class="text-center text-sm text-secondary">A confirmação do e-mail anterior foi cancelada. Informe o e-mail novamente.</p>
    @endif

    <form
        method="POST"
        action="{{ route('first-access.email.store') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <div x-data="{ email: @js(old('email', '')) }">
            <x-input-label for="email" value="E-mail institucional" />
            <x-text-input
                id="email"
                type="email"
                name="email"
                x-model="email"
                placeholder="seunome@aluno.cps.sp.gov.br"
                required
                autofocus
                autocomplete="email"
            >
                <x-slot name="icon">
                    <x-lucide-mail class="shrink-0" />
                </x-slot>
            </x-text-input>
            <p class="mt-small text-xs text-secondary">
                Nome gerado:
                <span
                    class="font-mono"
                    x-text="
                        email
                            ? email
                                  .trim()
                                  .split('@')[0]
                                  .normalize('NFD')
                                  .replace(/[\u0300-\u036f]/g, '')
                                  .toUpperCase()
                            : '—'
                    "
                ></span>
            </p>
            <p class="mt-small text-xs text-secondary">Após confirmar o e-mail, seu nome e identificador são gerados automaticamente. Não é preciso informá-los aqui.</p>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-send />
                Enviar código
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
