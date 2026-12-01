@props(['domain' => 'workerDomain'])

@if ($domain == 'worker')
    @php
        $domain = \Illuminate\Support\Str::start(__('auth.domain.worker'), '@');
    @endphp
@elseif ($domain == 'student')
    @php
        $domain = \Illuminate\Support\Str::start(__('auth.domain.student'), '@');
    @endphp
@endif

<div
    x-data="{
        email: @js(old('email', '')),
        domain: @js($domain),
        get local() {
            return this.email.split('@')[0].trim();
        },
        get generatedName() {
            return this.local
                .normalize('NFD')
                .replace(/[\u0300-\u036f]/g, '')
                .toUpperCase();
        },
        get suggestion() {
            const full = this.local + this.domain;

            if (! this.local || this.email.toLowerCase() === full.toLowerCase()) {
                return null;
            }

            return full;
        },
        complete() {
            if (! this.suggestion) return;

            this.email = this.suggestion;
            this.$nextTick(() => {
                this.$refs.email.dispatchEvent(new Event('input', { bubbles: true }));
                this.$refs.email.focus();
            });
        },
    }"
>
    <x-input-label for="email" :value="__('auth.register.label.email')" />

    <div class="space-y-small">
        <x-text-input
            id="email"
            x-ref="email"
            x-model="email"
            type="email"
            name="email"
            :placeholder="__('auth.placeholder.email')"
            required
            autocomplete="username"
        >
            <x-slot name="icon">
                <x-lucide-mail class="shrink-0" />
            </x-slot>
        </x-text-input>

        <x-form-info displayType="email" />

        <x-form-info>
            <x-slot name="primary">Nome gerado:</x-slot>
            <span x-text="generatedName"></span>
        </x-form-info>

        <x-secondary-text class="block px-small">
            O nome é gerado automaticamente a partir do e-mail e não pode ser alterado neste
            formulário.
        </x-secondary-text>

        <x-input-error :messages="$errors->get('email')" />
    </div>
</div>
