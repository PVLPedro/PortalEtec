@php
    $membersList = collect();

    foreach ($schoolClass->teachers as $teacher) {
        $membersList->push([
            'id' => $teacher->id,
            'user' => $teacher,
            'matricula' => null,
            'name' => $teacher->name,
            'role' => $teacher->role->value,
            'secondary' => $teacher->email,
            'is_student' => false,
            'side_id' => null,
            'rm' => null,
        ]);
    }

    foreach ($schoolClass->students as $matricula) {
        $membersList->push([
            'id' => $matricula->user->id,
            'user' => $matricula->user,
            'matricula' => $matricula,
            'name' => $matricula->user->name,
            'role' => $matricula->user->role->value,
            'secondary' => 'RM ' . $matricula->rm,
            'is_student' => true,
            'side_id' => $matricula->side_id,
            'rm' => $matricula->rm,
        ]);
    }

    $membersItems = $membersList
        ->values()
        ->map(function ($item, $index) {
            $user = $item['user'];
            $tag = $user->identifier ? '#' . $user->identifier : '';

            return [
                'id' => $item['id'],
                'name' => $item['name'] . $tag,
                'role' => $item['role'],
                'detail' => $item['secondary'],
                'index' => $index,
            ];
        })
        ->all();
@endphp

<div
    x-show="section == 'membersSection'"
    x-data="{
        perPage: 10,
        currentPage: 1,
        search: '',
        items: @js($membersItems),
        get filteredItems() {
            if (!this.search.trim()) return this.items;
            const q = this.search.toLowerCase().trim();
            return this.items.filter(item =>
                (item.name && item.name.toLowerCase().includes(q)) ||
                (item.role && item.role.toLowerCase().includes(q)) ||
                (item.detail && item.detail.toLowerCase().includes(q))
            );
        },
        get totalItems() {
            return this.filteredItems.length;
        },
        get totalPages() {
            return Math.max(1, Math.ceil(this.totalItems / this.perPage));
        },
        get rangeStart() {
            return this.totalItems === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
        },
        get rangeEnd() {
            return Math.min(this.currentPage * this.perPage, this.totalItems);
        },
        setPerPage(value) {
            this.perPage = value;
            this.currentPage = 1;
        },
        goToPage(page) {
            this.currentPage = Math.min(Math.max(page, 1), this.totalPages);
        },
        prevPage() {
            this.goToPage(this.currentPage - 1);
        },
        nextPage() {
            this.goToPage(this.currentPage + 1);
        },
        isItemVisible(idx) {
            const pos = this.filteredItems.findIndex(i => i.index === idx);
            if (pos === -1) return false;
            return Math.floor(pos / this.perPage) + 1 === this.currentPage;
        }
    }"
    x-transition:enter="transition ease-out duration-300"
    x-transition:enter-start="opacity-0 scale-95"
    x-transition:enter-end="opacity-100 scale-100"
    class="flex flex-col gap-regular"
>
    <div class="flex items-center gap-regular">
        <h2 class="flex-1 text-lg font-semibold">Membros da Turma</h2>
    </div>
    <div class="flex items-center gap-regular">
        <div
            class="flex flex-1 items-center justify-start gap-small rounded-small border border-border bg-bg-secondary p-small text-base text-text"
        >
            <label for="member-search">
                <x-lucide-user-search />
            </label>
            <input
                placeholder="Pesquisar Membro (Nome, Cargo ou Email/RM)"
                type="text"
                class="flex-1 border-b-2 border-b-transparent text-text outline-0 placeholder:text-secondary focus:border-b-(--color-school-class)"
                id="member-search"
                x-model="search"
                @input="currentPage = 1"
                @keydown.enter.prevent
            />
        </div>
        @if (auth()->user()->role === \App\Enums\Role::Coordenador)
            <div class="flex items-center gap-smaller">
                <x-primary-button
                    type="button"
                    @click="addMembersModal = true"
                    class="bg-accent text-text-white hover:bg-accent-hover"
                >
                    <x-lucide-user-plus />
                    <span>Adicionar Membros</span>
                </x-primary-button>

                <a
                    href="{{ route('users.index') }}"
                    class="group/tooltip flex size-10 items-center justify-center rounded-small border border-border bg-bg-secondary text-secondary hover:bg-bg-secondary-hover hover:text-text"
                >
                    <x-lucide-users class="size-5" />
                    <x-tooltip>Gerenciar em Usuários</x-tooltip>
                </a>
            </div>
        @endif
    </div>

    <x-class-content.pagination label="Membros" empty-text="Nenhum membro" />

    <div
        class="relative grid size-full max-h-200 grid-cols-[auto_1fr_repeat(3,auto)] rounded-regular border border-border"
    >
        <div class="col-span-full grid grid-cols-subgrid">
            @if (auth()->user()->role === \App\Enums\Role::Coordenador)
                <div class="col-span-full flex items-center justify-start gap-smaller p-large">
                    <x-primary-button
                        type="button"
                        class=""
                        x-bind:class="
                            selectionMode
                                ? 'bg-accent text-text-white hover:bg-accent-hover'
                                : 'bg-bg-primary text-text hover:bg-bg-primary-hover'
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
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0"
                        x-transition:enter-end="opacity-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100"
                        x-transition:leave-end="opacity-0"
                        class="flex flex-1 items-center gap-smaller"
                    >
                        <x-primary-button
                            type="button"
                            class="group/tooltip relative rounded-small bg-bg-primary p-small hover:bg-bg-primary-hover"
                            @click="selected = @js($schoolClass->students->pluck('user_id')->values())"
                        >
                            <x-icons.select-all />
                            <x-tooltip> Selecionar todos </x-tooltip>
                        </x-primary-button>
                        <x-primary-button
                            type="button"
                            class="group/tooltip relative rounded-small bg-bg-primary p-small hover:bg-bg-primary-hover"
                            @click="selected = []"
                        >
                            <x-icons.select-remove />
                            <x-tooltip> Limpar seleção </x-tooltip>
                        </x-primary-button>
                        <x-primary-button
                            type="button"
                            class="group/tooltip relative rounded-small bg-bg-primary p-small hover:bg-bg-primary-hover"
                            @click="selected = @js($schoolClass->students->pluck('user_id')->values()).filter(id => !selected.includes(id))"
                        >
                            <x-icons.select-invert />
                            <x-tooltip> Inverter seleção </x-tooltip>
                        </x-primary-button>
                    </div>

                    <x-primary-button
                        type="button"
                        class="items-center gap-small rounded-small p-small disabled:cursor-not-allowed"
                        x-bind:class="[
                            selectionMode ? 'flex' : 'hidden',
                            selected.length > 0
                                ? 'bg-danger text-text-white hover:bg-danger-hover'
                                : 'bg-bg-primary-disabled text-text-disabled',
                        ]"
                        x-bind:disabled="selected.length == 0"
                        @click="if (selected.length > 0) removeSelectedModal = true;"
                    >
                        <x-lucide-user-minus />
                        Remover selecionados
                    </x-primary-button>
                </div>
            @endif
        </div>
        <div class="col-span-full grid grid-cols-subgrid bg-(--color-school-class-bg)">
            <span class="col-start-2 flex flex-col justify-center p-large">
                <x-card-text>
                    <x-slot name="primary">
                        Nome
                        <x-dot />
                        Cargo
                    </x-slot>
                    <x-slot name="secondary">
                        RM / E-mail
                    </x-slot>
                </x-card-text>
            </span>
        </div>

        @forelse ($membersList as $index => $membro)
            @php
                $isStudent = $membro['is_student'];
                $user = $membro['user'];
                $matricula = $membro['matricula'];
            @endphp

            <div
                class="col-span-full grid grid-cols-subgrid gap-smaller border-t border-t-border p-smaller"
                x-show="isItemVisible({{ $index }})"
            >
                <label
                    for="{{ "user-checkbox" . $user->id }}"
                    class="relative flex h-16 items-center justify-center overflow-hidden transition-all"
                    :class="selectionMode
                        ? 'w-16 opacity-100 border-r border-r-border'
                        : 'w-0 opacity-0 border-0'"
                >
                    @if ($isStudent && $user->role !== \App\Enums\Role::Coordenador)
                        <input
                            type="checkbox"
                            id="{{ "user-checkbox" . $user->id }}"
                            class="peer size-6 appearance-none rounded-small border border-border shadow-md checked:bg-accent hover:bg-accent-bg checked:hover:bg-accent-hover"
                            value="{{ $user->id }}"
                            :disabled="!selectionMode"
                            x-model="selected"
                        />
                        <x-lucide-check
                            class="pointer-events-none absolute top-1/2 left-1/2 hidden size-4 -translate-1/2 stroke-3 peer-checked:block peer-checked:text-text-white peer-hover:block peer-hover:text-text peer-hover:opacity-50 peer-checked:peer-hover:text-text-white peer-checked:peer-hover:opacity-100"
                        />
                    @endif
                </label>
                <div class="group contents">
                    <label
                        for="{{ "user-checkbox" . $user->id }}"
                        class="flex flex-col justify-center rounded-regular p-regular"
                        @if ($isStudent && $user->role->value != 'coordenador')
                            :class="selectionMode &&
                            'hover:bg-bg-secondary-hover hover:cursor-pointer'"
                        @endif
                    >
                        <x-card-text>
                            <x-slot name="primary">
                                {{ $user->name }}
                                @if ($user->identifier)
                                    <x-tag class="text-xs">#{{ $user->identifier }}</x-tag>
                                @endif

                                <x-dot />
                                {{ $user->role->value }}
                            </x-slot>
                            <x-slot name="secondary">
                                {{ $membro['secondary'] }}
                            </x-slot>
                        </x-card-text>
                    </label>
                    @if (auth()->user()->role === \App\Enums\Role::Coordenador)
                        @if ($isStudent)
                            @include ('components.side-dropdown', ['matricula' => $matricula])
                        @else
                            <div class="flex items-center justify-center text-sm text-secondary">
                                —
                            </div>
                        @endif
                        <a
                            href="{{ route('users.edit', $user) }}"
                            class="group/tooltip relative flex items-center justify-center rounded-regular font-semibold text-border uppercase group-hover:text-accent hover:bg-bg-secondary-hover"
                        >
                            <span class="flex size-16 items-center justify-center">
                                <x-lucide-square-pen class="size-5" />
                                <x-tooltip> Editar </x-tooltip>
                            </span>
                        </a>
                        <span
                            class="group/tooltip relative flex items-center justify-center rounded-regular font-semibold text-border uppercase group-hover:text-danger hover:bg-bg-secondary-hover"
                            @click="userToRemove = {{ $user->id }}; userNameToRemove = @js($user->name); confirmUserRemove = true"
                        >
                            <span class="flex size-16 items-center justify-center">
                                <x-lucide-user-minus class="size-5" />
                                <x-tooltip> Remover </x-tooltip>
                            </span>
                        </span>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full flex items-center gap-regular p-regular">
                <p class="text-secondary">Nenhum Membro na Turma ainda.</p>
                @if (auth()->user()->role === \App\Enums\Role::Coordenador)
                    <x-form-link href="#" @click.prevent="addMembersModal = true">
                        Adicionar Membros
                        <x-slot name="icon">
                            <x-lucide-square-arrow-out-up-right class="size-4 stroke-3" />
                        </x-slot>
                    </x-form-link>
                @endif
            </div>
        @endforelse

        <div
            x-show="totalItems === 0 && items.length > 0"
            x-cloak
            class="col-span-full flex items-center gap-regular p-regular"
        >
            <p class="text-secondary">Nenhum membro encontrado com os termos pesquisados.</p>
        </div>
    </div>
</div>
