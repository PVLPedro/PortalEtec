@php
    $user = auth()->user();
    $isStudent = $user->isStudent();
@endphp

<x-account.page title="Minha Conta">
    <x-slot name="actions">
        <x-primary-button
            type="submit"
            form="password-form"
            class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
        >
            <x-lucide-check />
            {{ __('profile.save') }}
        </x-primary-button>
    </x-slot>

    <x-account.header :user="$user">
        <span class="capitalize">{{ $user->role->value }}</span>
        @if ($isStudent && $user->student?->rm)
            <x-dot />
            RM {{ $user->student->rm }}
        @elseif ($user->email)
            <x-dot />
            {{ $user->email }}
        @endif
    </x-account.header>

    <div class="grid items-start gap-regular lg:grid-cols-2">
        <x-account.section
            title="Dados da conta"
            description="Nome, e-mail e matrícula vêm do cadastro feito pela coordenação."
        >
            <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-regular">
                <x-class-content.detail label="Nome" icon="user">
                    <x-class-content.person :user="$user" />
                </x-class-content.detail>

                @if ($isStudent && $user->student?->rm)
                    <x-class-content.detail label="RM" icon="hash">
                        {{ $user->student->rm }}
                    </x-class-content.detail>
                @endif

                <x-class-content.detail label="E-mail" icon="mail">
                    {{ $user->email ?: 'Não informado' }}
                </x-class-content.detail>

                @if ($isStudent && $user->student?->schoolClass)
                    <x-class-content.detail label="Turma" icon="book-marked">
                        {{ $user->student->schoolClass->name }}
                    </x-class-content.detail>
                @endif
            </div>
        </x-account.section>

        @include ('profile.partials.update-password-form')
    </div>

    @if ($user->role === \App\Enums\Role::Coordenador)
        @include ('profile.partials.delete-user-form')
    @endif
</x-account.page>