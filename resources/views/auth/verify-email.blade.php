<x-auth-card
    :status="
        session('status') === 'verification-link-sent'
        ? __('auth.verify_email.link_sent')
        : session('status')
    "
>
    <p class="text-center text-sm text-secondary">
        {{
            __(
                'auth.verify_email.description',
            )
        }}
    </p>

    @auth
        <div
            class="flex w-full flex-col gap-1 rounded-small border border-border bg-bg-secondary p-small text-sm"
        >
            <p class="font-medium text-text">Seu identificador no Portal Etec</p>
            <p class="flex flex-wrap items-center gap-1.5 font-mono text-text">
                <span>{{ Auth::user()->name }}</span>
                @if (Auth::user()->formattedIdentifier)
                    <span
                        class="rounded bg-bg-primary px-1.5 py-0.5 text-xs text-secondary"
                        >{{ Auth::user()->formattedIdentifier }}</span
                    >
                @endif
            </p>
            <p class="text-xs text-secondary">Gerado automaticamente a partir do e-mail informado no cadastro.</p>
        </div>
    @endauth

    <div class="flex w-full flex-col gap-regular">
        <form method="POST" action="{{ route('verification.send') }}" class="w-full *:w-full">
            @csrf

            <x-accent-button>
                <x-lucide-mail />
                {{ __('auth.verify_email.resend') }}
            </x-accent-button>
        </form>

        <form method="POST" action="{{ route('logout') }}" class="w-full *:w-full">
            @csrf

            <x-primary-button>
                <x-lucide-log-out />
                {{ __('auth.verify_email.logout') }}
            </x-primary-button>
        </form>
    </div>
</x-auth-card>
