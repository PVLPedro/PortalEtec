<x-auth-card>
    <p class="text-center text-sm text-secondary">
        {{
            __(
                'auth.forgot_password.description',
            )
        }}
    </p>

    <form
        method="POST"
        action="{{ route('password.email') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <div>
            <x-input-label for="email" :value="__('auth.forgot_password.label.email')" />
            <x-text-input
                id="email"
                type="email"
                name="email"
                :value="old('email')"
                :placeholder="__('auth.placeholder.email')"
                required
                autofocus
                autocomplete="username"
            >
                <x-slot name="icon">
                    <x-lucide-mail class="shrink-0" />
                </x-slot>
            </x-text-input>
            <x-input-error :messages="$errors->get('email')" />
        </div>

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-send />
                {{ __('auth.forgot_password.submit') }}
            </x-accent-button>
        </div>
    </form>
</x-auth-card>
