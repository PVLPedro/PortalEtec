<x-account.section
    :title="__('profile.delete.title')"
    :description="__('profile.delete.description')"
    danger
>
    <div>
        <x-primary-button
            type="button"
            x-on:click="$dispatch('open-modal', { name: 'confirm-user-deletion' })"
            class="border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
        >
            <x-lucide-trash-2 />
            {{ __('profile.delete.button') }}
        </x-primary-button>
    </div>

    <x-app-modal
        name="confirm-user-deletion"
        :title="__('profile.delete.modal.title')"
        :action="route('profile.destroy')"
        :open="$errors->userDeletion->isNotEmpty()"
    >
        @method ('delete')

        <x-form-info>{{ __('profile.delete.modal.description') }}</x-form-info>

        <div class="flex flex-col gap-smaller">
            <x-input-label
                for="delete_account_password"
                :value="__('profile.delete.modal.password_placeholder')"
                class="sr-only"
            />
            <x-password-input
                id="delete_account_password"
                name="password"
                type="password"
                :placeholder="__('profile.delete.modal.password_placeholder')"
            />
            <x-input-error :messages="$errors->userDeletion->get('password')" />
        </div>

        <div class="flex justify-between">
            <x-primary-button
                type="button"
                @click="open = false"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
            >
                <x-lucide-x />
                {{ __('profile.delete.modal.cancel') }}
            </x-primary-button>
            <x-primary-button
                type="submit"
                class="border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
            >
                <x-lucide-trash-2 />
                {{ __('profile.delete.modal.confirm_button') }}
            </x-primary-button>
        </div>
    </x-app-modal>
</x-account.section>
