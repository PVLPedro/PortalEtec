<x-auth-card>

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

            <div x-show="role === 'coordenador'" x-cloak>
                <x-input-label for="coordinator_code" value="Código de autorização" />

                <x-text-input
                    id="coordinator_code"
                    name="coordinator_code"
                    type="text"
                    maxlength="6"
                    :value="old('coordinator_code')"
                    placeholder="Ex: A1B2C3"
                    autocomplete="off"
                    class="font-mono uppercase tracking-widest"
                    x-bind:required="role === 'coordenador'"
                    x-bind:disabled="role !== 'coordenador'"
                >
                    <x-slot name="icon">
                        <x-lucide-key-round class="shrink-0" />
                    </x-slot>
                </x-text-input>

                <x-input-error :messages="$errors->get('coordinator_code')" />
            </div>
        </div>

        <x-email-input domain="worker" />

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
            const WORKER_DOMAIN = @js (__('auth.domain.worker')).toLowerCase();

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
