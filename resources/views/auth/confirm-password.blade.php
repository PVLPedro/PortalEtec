<x-auth-card>
    <p class="text-center text-sm text-secondary">
        {{
            __(
                'auth.confirm_password.description',
            )
        }}
    </p>

    <form
        method="POST"
        action="{{ route('password.confirm') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <div>
            <x-input-label for="password" :value="__('auth.confirm_password.label.password')" />
            <x-password-input required autofocus />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-check />
                {{ __('auth.confirm_password.submit') }}
            </x-accent-button>
        </div>
    </form>
</x-auth-card>
