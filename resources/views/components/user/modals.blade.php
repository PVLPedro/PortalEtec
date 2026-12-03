{{--
    Modais da lista de usuários. A exclusão individual usa o <x-class-content.delete-modal /> da página.
    Os selects são <x-class-content.select> (Choices); como o select original fica oculto,
    o botão de confirmar só habilita depois da escolha (no lugar do "required").
--}}

{{-- Adicionar vários usuários selecionados a uma turma --}}
<x-backdrop x-show="schoolClassModal" x-cloak @keydown.escape.window="schoolClassModal = false">
    <x-form-modal
        method="POST"
        action="{{ route('users.add-to-classMultiple') }}"
        @click.outside="schoolClassModal = false"
    >
        @csrf

        <x-close-button @click="schoolClassModal = false" />

        <x-form-modal-title>Adicionar à Turma</x-form-modal-title>

        <template x-for="id in selected" :key="id">
            <input type="hidden" name="usuarios[]" :value="id" />
        </template>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="school_class_id"> Turma existente </x-input-label>
            <x-class-content.select
                id="school_class_id"
                name="school_class_id"
                placeholder="Selecione uma Turma"
                x-on:change="bulkClass = $event.target.value"
            >
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}">{{ $schoolClass->name }}</option>
                @endforeach
            </x-class-content.select>
        </div>

        <x-primary-link
            x-bind:href="bulkNewClassUrl"
            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
        >
            <x-lucide-plus />
            Criar nova turma
        </x-primary-link>

        <div class="flex justify-between">
            <x-primary-button
                type="button"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                @click="schoolClassModal = false"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-button>
            <x-primary-button
                type="submit"
                class="disabled:cursor-not-allowed"
                x-bind:class="
                    bulkClass
                        ? 'border-accent-hover bg-accent text-text-white hover:bg-accent-hover'
                        : 'border-border bg-bg-primary-disabled text-text-disabled'
                "
                x-bind:disabled="!bulkClass"
            >
                <x-lucide-check />
                Confirmar
            </x-primary-button>
        </div>
    </x-form-modal>
</x-backdrop>

{{-- Adicionar um aluno a uma turma --}}
<x-backdrop x-show="addModal" x-cloak @keydown.escape.window="addModal = false">
    @php
        $addToClassBaseAction = route('users.add-to-class', ['__USER_ID__']);
    @endphp

    <x-form-modal
        method="POST"
        x-bind:action="'{{ $addToClassBaseAction }}'.replace('__USER_ID__', userToAdd)"
        @click.outside="addModal = false"
    >
        @csrf

        <x-close-button @click="addModal = false" />

        <x-form-modal-title>Adicionar à Turma</x-form-modal-title>

        <x-form-info>
            Adicionar
            <span x-text="userRoleToAdd" class="capitalize"></span>
            <span x-text="userNameToAdd" class="font-semibold capitalize"></span>
            à turma abaixo. Apenas alunos são adicionados: professores entram na turma pelas disciplinas.
        </x-form-info>

        <div class="flex flex-col gap-smaller">
            <x-input-label for="school_class_id_single"> Turma </x-input-label>
            <x-class-content.select
                id="school_class_id_single"
                name="school_class_id"
                placeholder="Selecione uma Turma"
                x-on:change="singleClass = $event.target.value"
            >
                @foreach ($schoolClasses as $schoolClass)
                    <option value="{{ $schoolClass->id }}">{{ $schoolClass->name }}</option>
                @endforeach
            </x-class-content.select>
        </div>

        <x-primary-link
            x-bind:href="singleNewClassUrl"
            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
        >
            <x-lucide-plus />
            Criar nova turma
        </x-primary-link>

        <div class="flex justify-between">
            <x-primary-button
                type="button"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                @click="addModal = false"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-button>
            <x-primary-button
                type="submit"
                class="disabled:cursor-not-allowed"
                x-bind:class="
                    singleClass
                        ? 'border-accent-hover bg-accent text-text-white hover:bg-accent-hover'
                        : 'border-border bg-bg-primary-disabled text-text-disabled'
                "
                x-bind:disabled="!singleClass"
            >
                <x-lucide-check />
                Confirmar
            </x-primary-button>
        </div>
    </x-form-modal>
</x-backdrop>

{{-- Excluir vários usuários --}}
<x-backdrop
    x-show="deleteSelectedModal"
    x-cloak
    @keydown.escape.window="deleteSelectedModal = false"
>
    <x-form-modal
        method="POST"
        action="{{ route('users.destroyMultiple') }}"
        @click.outside="deleteSelectedModal = false"
        onsubmit="return confirm('Excluir os usuários selecionados? Esta ação não pode ser desfeita.');"
    >
        @csrf
        @method ('DELETE')

        <x-close-button @click="deleteSelectedModal = false" />

        <x-form-modal-title>Exclusão de Usuários</x-form-modal-title>

        <template x-for="id in selected" :key="id">
            <input type="hidden" name="ids[]" :value="id" />
        </template>

        <label for="bulk-password">
            <x-form-info>
                Confirme sua senha para excluir
                <span x-text="selected.length" class="font-semibold"></span>
                usuário(s) selecionado(s).
            </x-form-info>
        </label>

        <x-password-input
            id="bulk-password"
            type="password"
            name="password"
            placeholder="Sua senha"
        />

        <div class="flex justify-between">
            <x-primary-button
                type="button"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                @click="deleteSelectedModal = false"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-button>
            <x-primary-button
                type="submit"
                class="border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
            >
                <x-lucide-trash-2 />
                Excluir selecionados
            </x-primary-button>
        </div>
    </x-form-modal>
</x-backdrop>
