@php
    $isCoordinator = auth()->user()->role === \App\Enums\Role::Coordenador;
    $studentIds = $schoolClass->students->pluck('user_id')->values();

    $members = $schoolClass->teachers
        ->unique('id')
        ->map(fn($teacher) => ['user' => $teacher, 'matricula' => null, 'detail' => $teacher->email])
        ->concat(
            $schoolClass->students->map(
                fn($matricula) => [
                    'user' => $matricula->user,
                    'matricula' => $matricula,
                    'detail' => 'RM ' . $matricula->rm,
                ],
            ),
        )
        ->values();

    $search = $members->map(
        fn($member) => implode(' ', [
            $member['user']->name,
            $member['user']->identifier ? '#' . $member['user']->identifier : '',
            $member['user']->role->value,
            $member['detail'],
        ]),
    );
@endphp

<x-class-content.section id="membersSection" :items="$search">
    <x-class-content.toolbar
        title="Membros da Turma"
        icon="user-search"
        search-id="member-search"
        placeholder="Pesquisar Membro (Nome, Cargo ou Email/RM)"
    >
        @if ($isCoordinator)
            <x-primary-button
                type="button"
                @click="addMembersModal = true"
                class="border-2 border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
            >
                <x-lucide-user-plus />
                <span>Adicionar Membros</span>
            </x-primary-button>

            <x-primary-link
                href="{{ route('users.index') }}"
                class="group/tooltip relative flex h-full items-center justify-center rounded-small border-2 border-border bg-bg-secondary text-secondary hover:bg-bg-secondary-hover hover:text-text"
            >
                <x-lucide-users class="size-5" />
                <x-tooltip>Gerenciar em Usuários</x-tooltip>
            </x-primary-link>
        @endif
    </x-class-content.toolbar>

    <x-class-content.pagination label="Membros" empty-text="Nenhum membro" />

    <x-class-content.list
        columns="grid-cols-[auto_auto_1fr_auto_auto]"
        :headers="['', '', 'Membro', $isCoordinator ? 'Lado' : '', '']"
        empty="Nenhum Membro na Turma ainda."
        no-results="Nenhum membro encontrado com os termos pesquisados."
    >
        @if ($isCoordinator)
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
                        x-data="{ studentIds: @js($studentIds) }"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        class="flex flex-1 items-center gap-smaller"
                    >
                        @foreach ([
                                ['select-all', 'Selecionar todos', 'selected = [...studentIds]'],
                                ['select-remove', 'Limpar seleção', 'selected = []'],
                                [
                                    'select-invert',
                                    'Inverter seleção',
                                    'selected = studentIds.filter(id => !selected.includes(id))'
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
                                ? 'bg-danger text-text-white hover:bg-danger-hover border-danger-hover'
                                : 'bg-bg-primary-disabled text-text-disabled border-border',
                        ]"
                        x-bind:disabled="selected.length == 0"
                        @click="if (selected.length > 0) removeSelectedModal = true;"
                    >
                        <x-lucide-user-minus />
                        Remover selecionados
                    </x-primary-button>
                </div>
            </x-slot>

            <x-slot name="emptyAction">
                <x-form-link href="#" @click.prevent="addMembersModal = true">
                    Adicionar Membros
                    <x-slot name="icon">
                        <x-lucide-square-arrow-out-up-right class="size-4 stroke-3" />
                    </x-slot>
                </x-form-link>
            </x-slot>
        @endif

        @foreach ($members as $member)
            @php
                $user = $member['user'];
                $matricula = $member['matricula'];
                $selectable = $matricula && $user->role !== \App\Enums\Role::Coordenador;
            @endphp

            <x-class-content.list-row :index="$loop->index" :expand-column="false">
                <label
                    for="user-checkbox{{ $user->id }}"
                    class="relative flex h-16 items-center justify-center overflow-hidden transition-all"
                    :class="selectionMode
                        ? 'w-16 opacity-100 border-r border-r-border'
                        : 'w-0 opacity-0 border-0'"
                >
                    @if ($selectable)
                        <x-class-content.checkbox
                            id="user-checkbox{{ $user->id }}"
                            value="{{ $user->id }}"
                            x-bind:disabled="!selectionMode"
                            x-model="selected"
                        />
                    @endif
                </label>

                <x-avatar :name="$user->name" class="ml-small" />

                <label
                    for="user-checkbox{{ $user->id }}"
                    class="flex flex-col justify-center rounded-regular p-regular"
                    @if ($selectable)
                        :class="selectionMode && 'hover:cursor-pointer hover:bg-bg-secondary-hover'"
                    @endif
                >
                    <span class="font-medium">
                        <x-class-content.person :user="$user" />
                        <x-dot />
                        {{ $user->role->value }}
                    </span>
                    <x-secondary-text>{{ $member['detail'] }}</x-secondary-text>
                </label>

                @if (!$isCoordinator)
                    <span></span>
                @elseif ($matricula)
                    @include ('components.side-dropdown', ['matricula' => $matricula])
                @else
                    <div class="flex items-center justify-center text-sm text-secondary">—</div>
                @endif

                <x-slot name="actions">
                    @if ($isCoordinator)
                        <x-class-content.icon-action
                            :href="route('users.edit', $user)"
                            icon="square-pen"
                            label="Editar"
                        />
                        <x-class-content.icon-action
                            icon="user-minus"
                            tone="danger"
                            label="Remover"
                            data-id="{{ $user->id }}"
                            data-name="{{ $user->name }}"
                            x-on:click="
                                userToRemove = Number($el.dataset.id);
                                userNameToRemove = $el.dataset.name;
                                confirmUserRemove = true;
                            "
                        />
                    @endif
                </x-slot>
            </x-class-content.list-row>
        @endforeach
    </x-class-content.list>
</x-class-content.section>
