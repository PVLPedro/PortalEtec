@props(['title'])

{{--
    Moldura das telas de conta (editar a si mesmo / editar usuário): voltar + título + ações,
    aviso de status e o modal único de exclusão (<x-class-content.delete-modal />).
    Slot "actions": botões do cabeçalho (ex.: Cancelar / Salvar com form="id-do-form").
--}}
@php
    // Chaves de status do Breeze viram mensagem; qualquer outro texto aparece como veio.
    $flash = session('status');
    $flash = ['password-updated' => __('profile.saved'), 'profile-updated' => __('profile.saved')][$flash] ?? $flash;

    if ($flash === 'verification-link-sent') {
        $flash = null;
    }
@endphp

<x-app-layout>
    <div
        x-data="{
            confirmContentDelete: false,
            contentDeleteAction: '',
            contentDeleteName: '',
        }"
        class="flex size-full flex-col gap-regular *:w-full"
    >
        <div class="flex items-center gap-regular">
            <x-back-link />
            <h2 class="flex-1 text-xl font-semibold">{{ $title }}</h2>
            <span class="flex flex-1 items-center justify-end gap-small">
                {{ $actions ?? '' }}
            </span>
        </div>

        @if ($flash)
            <div class="rounded-small bg-accent-bg p-regular text-accent">{{ $flash }}</div>
        @endif

        {{ $slot }}

        <x-class-content.delete-modal />
    </div>
</x-app-layout>
