{{--
    Lista de usuários (no padrão da lista de membros da turma).
    Também é devolvida pelo users.filtrar (innerHTML de #tabela-usuarios), então só depende de $usuarios.
    Usa o estado da página (selectionMode, selected, addModal, confirmContentDelete...) e o `section` do index.
--}}
@php
    $coordinator = \App\Enums\Role::Coordenador;
    $student = \App\Enums\Role::Aluno;

    // Coordenadores não entram em seleção em lote, nem editam/excluem por aqui.
    $selectableIds = $usuarios->filter(fn($u) => $u->role !== $coordinator)->pluck('id')->values();

    $detail = fn($u) => $u->role === $student
        ? 'RM ' . $u->etecs->first()?->pivot->rm
        : $u->email;

    $search = $usuarios->map(
        fn($u) => implode(' ', [
            $u->name,
            $u->identifier ? '#' . $u->identifier : '',
            $u->role->value,
            $detail($u),
        ]),
    );

    $create = [
        'href' => route('students.bulk.create'),
        'label' => 'Cadastrar Alunos',
        'icon' => 'user-plus',
    ];
@endphp

<x-class-content.section id="usersSection" :items="$search">
    <x-class-content.toolbar
        title="Usuários da Etec"
        icon="user-search"
        search-id="user-search"
        placeholder="Pesquisar Usuário (Nome, Cargo ou Email/RM)"
        :create="$create"
    />

    <x-class-content.pagination color="--color-accent" label="Usuários" empty-text="Nenhum usuário" />

    <x-class-content.list
        columns="grid-cols-[auto_auto_1fr_auto]"
        :headers="['', '', 'Usuário', '']"
        empty="Nenhum usuário encontrado."
        no-results="Nenhum usuário encontrado com os termos pesquisados."
    >
        <x-slot name="above">
            <div class="col-span-full flex items-center justify-start gap-smaller p-large">
                <x-primary-button
                    type="button"
                    class="border-2"
                    x-bind:class="
                        selectionMode
                            ? 'bg-accent border-accent-hover text-text-white hover:bg-accent-hover'
                            : 'bg-bg-primary border-border text-text hover:bg-bg-primary-hover'
                    "
                    @click="
                        selectionMode = !selectionMode;
                        selected = [];
                    "
                >
                    <x-lucide-copy x-show="!selectionMode" class="text-inherit" />
                    <x-lucide-copy-x x-show="selectionMode" x-cloak />
                    <span x-show="!selectionMode">Selecionar usuários</span>
                    <span x-show="selectionMode" x-cloak>Cancelar seleção</span>
                </x-primary-button>

                <div
                    x-show="selectionMode"
                    x-cloak
                    x-data="{ selectableIds: @js($selectableIds) }"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    class="flex flex-1 items-center gap-smaller"
                >
                    @foreach ([
                            ['select-all', 'Selecionar todos', 'selected = [...selectableIds]'],
                            ['select-remove', 'Limpar seleção', 'selected = []'],
                            [
                                'select-invert',
                                'Inverter seleção',
                                'selected = selectableIds.filter(id => !selected.includes(id))'
                            ]
                        ]
                        as [$icon, $label, $action])
                        <x-primary-button
                            type="button"
                            class="group/tooltip relative rounded-small border-border bg-bg-primary p-small hover:bg-bg-primary-hover"
                            x-on:click="{{ $action }}"
                        >
                            <x-dynamic-component :component="'icons.' . $icon" />
                            <x-tooltip>{{ $label }}</x-tooltip>
                        </x-primary-button>
                    @endforeach
                </div>

                <x-primary-button
                    type="button"
                    class="items-center gap-small rounded-small p-small disabled:cursor-not-allowed"
                    x-bind:class="[
                        selectionMode ? 'flex' : 'hidden',
                        selected.length > 0
                            ? 'bg-accent text-text-white hover:bg-accent-hover border-accent-hover'
                            : 'bg-bg-primary-disabled text-text-disabled border-border',
                    ]"
                    x-bind:disabled="selected.length == 0"
                    @click="if (selected.length > 0) schoolClassModal = true;"
                >
                    <x-lucide-book-plus />
                    Adicionar à Turma
                </x-primary-button>

                <x-primary-button
                    type="button"
                    class="items-center gap-small rounded-small p-small disabled:cursor-not-allowed"
                    x-bind:class="[
                        selectionMode ? 'flex' : 'hidden',
                        selected.length > 0
                            ? 'bg-danger text-text-white hover:bg-danger-hover border-danger-hover'
                            : 'bg-bg-primary-disabled text-text-disabled border-border',
                    ]"
                    x-bind:disabled="selected.length == 0"
                    @click="if (selected.length > 0) deleteSelectedModal = true;"
                >
                    <x-lucide-trash-2 />
                    Excluir selecionados
                </x-primary-button>
            </div>
        </x-slot>

        @foreach ($usuarios as $usuario)
            @php
                $isCoordinator = $usuario->role === $coordinator;
                $isStudent = $usuario->role === $student;
            @endphp

            <x-class-content.list-row :index="$loop->index" :expand-column="false">
                <label
                    for="user-checkbox{{ $usuario->id }}"
                    class="relative flex h-16 items-center justify-center overflow-hidden transition-all"
                    :class="selectionMode
                        ? 'w-16 opacity-100 border-r border-r-border'
                        : 'w-0 opacity-0 border-0'"
                >
                    @unless ($isCoordinator)
                        <x-class-content.checkbox
                            id="user-checkbox{{ $usuario->id }}"
                            value="{{ $usuario->id }}"
                            x-bind:disabled="!selectionMode"
                            x-model="selected"
                        />
                    @endunless
                </label>

                <x-avatar :name="$usuario->name" class="ml-small" />

                <label
                    for="user-checkbox{{ $usuario->id }}"
                    class="flex flex-col justify-center rounded-regular p-regular"
                    @unless ($isCoordinator)
                        :class="selectionMode && 'hover:cursor-pointer hover:bg-bg-secondary-hover'"
                    @endunless
                >
                    <span class="font-medium">
                        <x-class-content.person :user="$usuario" />
                        <x-dot />
                        <span class="capitalize">{{ $usuario->role->value }}</span>
                    </span>
                    <x-secondary-text>{{ $detail($usuario) }}</x-secondary-text>
                </label>

                <x-slot name="actions">
                    @unless ($isCoordinator)
                        <x-class-content.icon-action
                            :href="route('users.edit', $usuario)"
                            icon="square-pen"
                            label="Editar"
                        />

                        @if ($isStudent)
                            <x-class-content.icon-action
                                icon="book-plus"
                                label="Adicionar à Turma"
                                data-id="{{ $usuario->id }}"
                                data-name="{{ $usuario->name }}"
                                data-role="{{ $usuario->role->value }}"
                                x-on:click="
                                    userToAdd = Number($el.dataset.id);
                                    userNameToAdd = $el.dataset.name;
                                    userRoleToAdd = $el.dataset.role;
                                    addModal = true;
                                "
                            />
                        @else
                            {{-- mantém o alinhamento dos ícones --}}
                            <span class="size-16" aria-hidden="true"></span>
                        @endif

                        <x-class-content.delete-button
                            :action="route('users.destroy', $usuario)"
                            :name="$usuario->name"
                            label="Excluir"
                        />
                    @endunless
                </x-slot>
            </x-class-content.list-row>
        @endforeach
    </x-class-content.list>
</x-class-content.section>
