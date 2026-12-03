<x-account.section
    :title="__('profile.password.title')"
    :description="__('profile.password.description')"
>
    <form
        id="password-form"
        method="post"
        action="{{ route('auth-password.update') }}"
        class="flex flex-col gap-regular"
    >
        @csrf
        @method ('put')

        <div class="flex flex-col gap-smaller">
            <x-input-label
                for="update_password_current_password"
                :value="__('profile.password.label.current_password')"
            />
            <x-password-input
                id="update_password_current_password"
                name="current_password"
                type="password"
                autocomplete="current-password"
            />
            <x-input-error :messages="$errors->updatePassword->get('current_password')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label
                for="update_password_password"
                :value="__('profile.password.label.new_password')"
            />
            <x-password-input
                id="update_password_password"
                name="password"
                type="password"
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->updatePassword->get('password')" />
        </div>

        <div class="flex flex-col gap-smaller">
            <x-input-label
                for="update_password_password_confirmation"
                :value="__('profile.password.label.confirm_password')"
            />
            <x-password-input
                id="update_password_password_confirmation"
                name="password_confirmation"
                type="password"
                autocomplete="new-password"
            />
            <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" />
        </div>
    </form>
</x-account.section>
