{{--
    Modal único de exclusão de conteúdo (disciplina, atividade, material, comunicado).
    Precisa das variáveis Alpine: confirmContentDelete, contentDeleteAction, contentDeleteName.
    Os botões <x-class-content.delete-button> preenchem essas variáveis.
--}}
<x-backdrop
    x-show="confirmContentDelete"
    x-cloak
    @keydown.escape.window="confirmContentDelete = false"
>
    <x-form-modal
        method="POST"
        x-bind:action="contentDeleteAction"
        @click.outside="confirmContentDelete = false"
    >
        @csrf
        @method ('DELETE')

        <x-close-button @click="confirmContentDelete = false" />

        <x-form-modal-title>Exclusão</x-form-modal-title>

        <label for="content-delete-password">
            <x-form-info>
                Confirme sua senha para excluir
                <span x-text="contentDeleteName" class="font-semibold"></span>
            </x-form-info>
        </label>

        <x-password-input
            id="content-delete-password"
            type="password"
            name="password"
            required
            class="flex w-full items-center gap-small rounded-small border border-border p-small text-text"
            placeholder="Sua senha"
        />

        <div class="flex justify-between">
            <x-primary-button
                type="button"
                @click="confirmContentDelete = false"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-button>
            <x-primary-button type="submit" class="bg-danger text-text-white hover:bg-danger-hover">
                <x-lucide-trash-2 />
                Excluir
            </x-primary-button>
        </div>
    </x-form-modal>
</x-backdrop>
