<x-auth-card>
    <form
        method="POST"
        action="{{ route('password.store') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}" />

        <div>
            <x-input-label for="email" :value="__('auth.reset_password.label.email')" />
            <x-text-input
                id="email"
                type="email"
                name="email"
                :value="old('email', $request->email)"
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

        <div>
            <x-input-label for="password" :value="__('auth.reset_password.label.password')" />
            <x-password-input
                :placeholder="__('auth.placeholder.password')"
                autocomplete="new-password"
                required
            />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div>
            <x-input-label
                for="password_confirmation"
                :value="__('auth.reset_password.label.confirm_password')"
            />
            <x-password-input
                id="password_confirmation"
                name="password_confirmation"
                :placeholder="__('auth.placeholder.password')"
                autocomplete="new-password"
                required
            />
            <x-input-error :messages="$errors->get('password_confirmation')" />
        </div>

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-check />
                {{ __('auth.reset_password.submit') }}
            </x-accent-button>
        </div>
    </form>
</x-auth-card>
