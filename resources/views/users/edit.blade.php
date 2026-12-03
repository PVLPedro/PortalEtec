@php
    // Os dois formulários usam o campo "password": o _method flashado diz qual deles falhou.
    $deleteFailed = old('_method') === 'DELETE';
    $isStudent = $user->isStudent();
@endphp

<x-account.page title="Editar Usuário">
    <x-slot name="actions">
        <x-primary-link
            :href="route('users.index')"
            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
        >
            <x-lucide-x />
            Cancelar
        </x-primary-link>
        <x-primary-button
            type="submit"
            form="user-form"
            class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
        >
            <x-lucide-check />
            Salvar
        </x-primary-button>
    </x-slot>

    @if ($deleteFailed)
        @error ('password')
            <div class="rounded-small bg-danger/15 p-regular text-danger">{{ $message }}</div>
        @enderror
    @endif

    <x-account.header :user="$user">
        <span class="capitalize">{{ $user->role->value }}</span>
        @if ($isStudent)
            <x-dot />
            RM {{ $rm }}
        @elseif ($user->email)
            <x-dot />
            {{ $user->email }}
        @endif
    </x-account.header>

    <form
        id="user-form"
        method="POST"
        action="{{ route('users.update', $user) }}"
        class="grid items-start gap-regular lg:grid-cols-2"
    >
        @csrf
        @method ('PUT')
        <input type="hidden" name="role" value="{{ old('role', $user->role->value) }}" />

        <x-account.section
            title="Dados do usuário"
            description="Nome, RM e e-mail vêm do cadastro e não são alterados por aqui."
        >
            <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-regular">
                <x-class-content.detail label="Nome" icon="user">
                    <x-class-content.person :user="$user" />
                </x-class-content.detail>

                @if ($isStudent)
                    <x-class-content.detail label="RM" icon="hash">
                        {{ $rm }}
                    </x-class-content.detail>
                @endif

                <x-class-content.detail
                    :label="$isStudent ? 'E-mail institucional' : 'E-mail'"
                    icon="mail"
                >
                    {{ $user->email ?: 'Não informado' }}
                </x-class-content.detail>
            </div>

            @if ($isStudent)
                <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-regular">
                    <div class="flex flex-col gap-smaller">
                        <x-input-label for="school_class_id"> Turma </x-input-label>
                        <x-class-content.select
                            id="school_class_id"
                            name="school_class_id"
                            placeholder="Sem turma"
                        >
                            @foreach ($classes as $class)
                                <option
                                    value="{{ $class->id }}"
                                    @selected ((string) old('school_class_id', $currentClassId) === (string) $class->id)
                                >
                                    {{ $class->name }}
                                </option>
                            @endforeach
                        </x-class-content.select>
                        <x-input-error :messages="$errors->get('school_class_id')" />
                    </div>

                    <div class="flex flex-col gap-smaller">
                        <x-input-label for="side_id"> Lado </x-input-label>
                        <x-class-content.select
                            id="side_id"
                            name="side_id"
                            placeholder="Não definido"
                            :search="false"
                        >
                            @foreach ($sides as $side)
                                <option
                                    value="{{ $side->id }}"
                                    @selected ((int) old('side_id', optional($userStudent)->side_id) === $side->id)
                                >
                                    {{ $side->name }}
                                </option>
                            @endforeach
                        </x-class-content.select>
                        <x-input-error :messages="$errors->get('side_id')" />
                    </div>
                </div>
            @endif
        </x-account.section>

        <x-account.section
            title="Senha"
            description="Deixe em branco para manter a senha atual."
        >
            @if ($isStudent)
                <x-class-content.detail label="Senha inicial (gerada no cadastro)" icon="key-round">
                    <span class="font-mono">{{ $user->initial_password ?? '—' }}</span>
                </x-class-content.detail>
                <x-form-info>
                    Entregue esta senha ao aluno para o primeiro acesso. Ela não muda, e deixa de
                    valer para login se o aluno trocar a própria senha.
                </x-form-info>
            @endif

            <div class="flex flex-col gap-smaller">
                <x-input-label for="new_password" value="Nova senha (opcional)" />
                <x-password-input
                    id="new_password"
                    name="password"
                    type="password"
                    autocomplete="new-password"
                />
                <x-input-error :messages="$deleteFailed ? [] : $errors->get('password')" />
            </div>

            <div class="flex flex-col gap-smaller">
                <x-input-label for="new_password_confirmation" value="Confirmar nova senha" />
                <x-password-input
                    id="new_password_confirmation"
                    name="password_confirmation"
                    type="password"
                    autocomplete="new-password"
                />
                <x-input-error :messages="$errors->get('password_confirmation')" />
            </div>
        </x-account.section>
    </form>

    @if ($user->role !== \App\Enums\Role::Coordenador)
        <x-account.section
            title="Excluir usuário"
            description="A exclusão remove o usuário e não pode ser desfeita. Você confirma com a sua senha."
            danger
        >
            <div>
                <x-primary-button
                    type="button"
                    data-action="{{ route('users.destroy', $user) }}"
                    data-name="{{ $user->name }}"
                    x-on:click="
                        contentDeleteAction = $el.dataset.action;
                        contentDeleteName = $el.dataset.name;
                        confirmContentDelete = true;
                    "
                    class="border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
                >
                    <x-lucide-trash-2 />
                    {{ __('users.edit.delete_button') }}
                </x-primary-button>
            </div>
        </x-account.section>
    @endif
</x-account.page>