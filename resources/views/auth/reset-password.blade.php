<x-auth-card>
    <form
        method="POST"
        action="{{ route('password.update') }}"
        class="flex w-full flex-col gap-large"
    >
        @csrf

        <x-form-text> Agora crie uma nova senha e guarde-a para não esquecer. </x-form-text>

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}" />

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
