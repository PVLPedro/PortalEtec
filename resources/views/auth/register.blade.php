<x-auth-card>
    @php
        $workerDomain = \Illuminate\Support\Str::start(__('auth.domain.worker'), '@');
    @endphp

    <div class="flex w-full flex-col gap-regular *:flex-1">
        <x-form-link href="{{ url('/') }}">
            <x-lucide-chevron-left />
            Voltar para a seleção
        </x-form-link>
        <x-form-link href="{{ route('login') }}">
            Já possui uma conta? Entre
            <x-lucide-square-arrow-out-up-right class="size-4 stroke-3" />
        </x-form-link>
        <x-form-text>
            Criando uma conta
            <x-lucide-user-plus />
        </x-form-text>
    </div>

    <form method="POST" action="{{ route('register') }}" class="flex w-full flex-col gap-large">
        @csrf

        <div x-data="{ role: @js(old('role', '')) }" class="flex flex-col gap-large">
            <div>
                <x-input-label for="role" :value="__('auth.register.label.role')" />

                <select id="role" name="role" x-model="role" required>
                    <option value="">Selecione um cargo</option>
                    @foreach (\App\Enums\Role::cases() as $roleCase)
                        @continue ($roleCase === \App\Enums\Role::Aluno)
                        <option
                            value="{{ $roleCase->value }}"
                            @selected (old('role') == $roleCase->value)
                        >
                            {{ $roleCase->name }}
                        </option>
                    @endforeach
                </select>

                <x-input-error :messages="$errors->get('role')" />
            </div>

            <div x-show="role !== ''" x-cloak>
                <x-input-label for="etec-worker" :value="__('auth.register.label.etec_worker')" />

                <select multiple id="etec-worker" name="etecs[]">
                    @foreach ($etecs as $etec)
                        <option
                            value="{{ $etec->id }}"
                            @selected (in_array($etec->id, old('etecs', [])))
                        >
                            {{ $etec->name }} ({{ $etec->code }})
                        </option>
                    @endforeach
                </select>

                <x-input-error :messages="$errors->get('etecs')" />
            </div>
        </div>

        <div
            x-data="{
                email: @js(old('email', '')),
                domain: @js($workerDomain),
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

                <button
                    type="button"
                    x-on:click="complete()"
                    :disabled="!suggestion"
                    class="flex w-full items-center justify-between gap-regular rounded-small border-2 border-border bg-bg-primary p-regular outline-0 focus-visible:border-accent enabled:cursor-pointer enabled:hover:bg-bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <x-secondary-text class="min-w-0 truncate">
                        <span x-text="suggestion ?? (local ? email : 'Sugestão de email')"></span>
                    </x-secondary-text>
                    <span class="text-sm font-semibold">Autocompletar</span>
                </button>

                <x-form-info>
                    Nome gerado:
                    <span x-text="generatedName || '—'"></span>
                </x-form-info>

                <x-secondary-text class="block px-small">
                    O nome é gerado automaticamente a partir do e-mail e não pode ser alterado neste
                    formulário.
                </x-secondary-text>

                <x-input-error :messages="$errors->get('email')" />
            </div>
        </div>

        <div>
            <x-input-label for="password" :value="__('auth.register.label.password')" />
            <x-password-input
                :placeholder="__('auth.placeholder.password')"
                autocomplete="new-password"
                required
            />
            <x-input-error :messages="$errors->get('password')" />
        </div>

        <div class="w-full *:w-full">
            <x-accent-button>
                <x-lucide-user-plus />
                {{ __('auth.register.sign_up') }}
            </x-accent-button>
        </div>
    </form>

    @push ('scripts')
        <script>
            const WORKER_DOMAIN = @js ($workerDomain).toLowerCase();

            $(function () {
                const roleSelect = document.getElementById('role');

                new Choices(roleSelect, {
                    searchEnabled: false,
                    itemSelectText: '',
                    shouldSort: false,
                });

                roleSelect.addEventListener('change', (event) => {
                    Alpine.$data(roleSelect.closest('[x-data]')).role = event.target.value;
                });

                new Choices('#etec-worker', {
                    searchEnabled: true,
                    removeItemButton: true,
                    itemSelectText: '',
                    placeholder: true,
                    placeholderValue: 'Etec na qual trabalha (pode selecionar múltiplas)',
                });

                bindLiveValidation('#email', isValidEmail);
            });

            function bindLiveValidation(selector, validator) {
                $(selector)
                    .on('blur', function () {
                        $(this).data('touched', true);
                        setFeedback(this, validator(this.value));
                    })
                    .on('input', function () {
                        if ($(this).data('touched')) {
                            setFeedback(this, validator(this.value));
                        }
                    });
            }

            // O "!" garante que a cor vença o border-border do x-text-input
            function setFeedback(el, isValid) {
                $(el)
                    .toggleClass('border-green-500!', isValid)
                    .toggleClass('border-red-500!', !isValid)
                    .attr('aria-invalid', !isValid);
            }

            function isValidEmail(email) {
                const value = email.trim().toLowerCase();

                return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value) && value.endsWith(WORKER_DOMAIN);
            }
        </script>
    @endpush
</x-auth-card>
