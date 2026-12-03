<x-app-layout>
    <style>
        :root {
            --color-school-class: var(--color-{{ $schoolClass->color->code }});
            --color-school-class-bg: var(--color-{{ $schoolClass->color->code }}-bg);
        }
    </style>
    @php
        $sections = [
            'disciplinas' => 'disciplinesSection',
            'atividades' => 'activitiesSection',
            'comunicados' => 'announcementsSection',
            'membros' => 'membersSection',
        ];
        $initialSection = $sections[request('secao')] ?? 'disciplinesSection';
        $sectionSlugs = array_flip($sections);

        $availableStudentsData = ($availableStudents ?? collect())
            ->map(function ($student) use ($schoolClass) {
                $studentClass = $student->student?->schoolClass;
                return [
                    'id' => $student->id,
                    'name' => $student->name,
                    'rm' => $student->etecs->first()?->pivot->rm ?? ($student->student?->rm ?? '—'),
                    'grade_id' => $studentClass?->grade_id,
                    'grade_name' => $studentClass?->grade?->name ?? 'Sem turma',
                    'class_name' => $studentClass?->name ?? 'Sem turma',
                    'already_in_class' => $student->student?->school_class_id === $schoolClass->id,
                ];
            })
            ->values()
            ->all();
    @endphp
    <div
        x-data="{
            editingModal: false,
            confirmDeleteModal: false,
            userToRemove: null,
            userNameToRemove: null,
            confirmUserRemove: false,
            selectionMode: false,
            hoveredRow: null,
            selected: [],
            removeSelectedModal: false,
            userName: 'name',
            userRole: 'role',
            section: '{{ $initialSection }}',
            slugToId: @js($sections),
            idToSlug: @js($sectionSlugs),
            addMembersModal: false,
            confirmContentDelete: false,
            contentDeleteAction: '',
            contentDeleteName: '',
            availableStudents: @js($availableStudentsData),
            addSelected: [],
            modalSearch: '',
            modalGradeFilter: '',
            modalOnlyWithoutClass: false,
            get filteredAvailableStudents() {
                let list = this.availableStudents.filter(s => !s.already_in_class);
                if (this.modalOnlyWithoutClass) {
                    list = list.filter(s => s.class_name === 'Sem turma');
                }
                if (this.modalGradeFilter) {
                    list = list.filter(s => String(s.grade_id) === String(this.modalGradeFilter));
                }
                if (this.modalSearch.trim()) {
                    const q = this.modalSearch.toLowerCase().trim();
                    list = list.filter(s =>
                        s.name.toLowerCase().includes(q) ||
                        String(s.rm).toLowerCase().includes(q) ||
                        s.class_name.toLowerCase().includes(q)
                    );
                }
                return list;
            },
            visibleIds: new Set(),
            refreshVisible() {
                this.visibleIds = new Set(this.filteredAvailableStudents.map(s => s.id));
            },
            selectAllAvailable() {
                this.addSelected = Array.from(new Set([...this.addSelected, ...this.filteredAvailableStudents.map(s => s.id)]));
            },
            invertAvailable() {
                const next = new Set(this.addSelected);
                this.filteredAvailableStudents.forEach(s => next.has(s.id) ? next.delete(s.id) : next.add(s.id));
                this.addSelected = Array.from(next);
            },
            clearAvailable() {
                this.addSelected = [];
            },
        }"
        x-init="
            refreshVisible();
            $watch('modalSearch', () => refreshVisible());
            $watch('modalGradeFilter', () => refreshVisible());
            $watch('modalOnlyWithoutClass', () => refreshVisible());
            $watch('section', (id) => {
                const url = new URL(window.location.href);
                url.searchParams.set('secao', idToSlug[id]);
                history.replaceState(null, '', url);
                $dispatch('section-changed', idToSlug[id]);
            });
        "
        x-on:set-section.window="section = slugToId[$event.detail] ?? section"
        class="grid size-full grid-rows-[auto_auto_1fr] gap-regular *:w-full"
    >
        <div class="flex items-center gap-regular">
            <x-back-link />
            <h2 class="flex-1 text-xl font-semibold">Turma</h2>
        </div>
        @if (session('status'))
            <div class="rounded-small bg-accent-bg p-regular text-accent">
                {{ session('status') }}
            </div>
        @endif

        @error ('password')
            <div class="rounded-small bg-danger/15 p-regular text-danger">{{ $message }}</div>
        @enderror

        @if (auth()->user()->role === \App\Enums\Role::Coordenador)
            <div class="contents" id="modals">
                <x-app-modal
                    name="edit-class"
                    title="Edição da Turma"
                    :action="route('school-classes.update', $schoolClass)"
                >
                    @csrf
                    @method ('PUT')

                    <div class="space-y-regular">
                        <div>
                            <x-input-label for="course_id"> Curso </x-input-label>
                            <x-class-content.select id="course_id" name="course_id">
                                @foreach ($courses as $course)
                                    <option
                                        value="{{ $course->id }}"
                                        @selected ($course->id === $schoolClass->course_id)
                                    >
                                        {{ $course->name }}
                                    </option>
                                @endforeach
                            </x-class-content.select>
                            <x-secondary-text>
                                Atualmente: {{ $schoolClass->course->name }}
                            </x-secondary-text>
                            <x-input-error :messages="$errors->get('course_id')" class="" />
                        </div>
                        <div>
                            <x-input-label for="grade_id"> Série </x-input-label>
                            <x-class-content.select id="grade_id" name="grade_id">
                                @foreach ($grades as $grade)
                                    <option
                                        value="{{ $grade->id }}"
                                        @selected ($grade->id === $schoolClass->grade_id)
                                    >
                                        {{ $grade->name }}
                                    </option>
                                @endforeach
                            </x-class-content.select>
                            <x-secondary-text>
                                Atualmente: {{ $schoolClass->grade->name }}
                            </x-secondary-text>
                            <x-input-error :messages="$errors->get('grade_id')" class="" />
                        </div>
                        <div>
                            <x-input-label for="shift_id"> Turno </x-input-label>
                            <x-class-content.select id="shift_id" name="shift_id">
                                @foreach ($shifts as $shift)
                                    <option
                                        value="{{ $shift->id }}"
                                        @selected ($shift->id === $schoolClass->shift_id)
                                    >
                                        {{ $shift->name }}
                                    </option>
                                @endforeach
                            </x-class-content.select>
                            <x-secondary-text>
                                Atualmente: {{ $schoolClass->shift->name }}
                            </x-secondary-text>
                            <x-input-error :messages="$errors->get('shift_id')" class="" />
                        </div>
                        <div>
                            <x-input-label for="color_id" value="Cor" class="" />
                            <x-class-content.select
                                id="color_id"
                                name="color_id"
                                placeholder="Selecione uma cor"
                                swatch
                            >
                                @foreach ($colors as $color)
                                    <option
                                        value="{{ $color->id }}"
                                        data-custom-properties='{"colorCode": "{{ $color->code }}"}'
                                        @selected ($color->id === $schoolClass->color_id)
                                    >
                                        {{ $color->name }}
                                    </option>
                                @endforeach
                            </x-class-content.select>
                            <x-input-error :messages="$errors->get('color_id')" class="" />
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <x-primary-button
                            type="button"
                            @click="open = false"
                            class="border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                        >
                            <x-lucide-x />
                            Cancelar
                        </x-primary-button>
                        <x-primary-button
                            type="button"
                            @click="
                                open = false;
                                $dispatch('open-modal', { name: 'delete-class' });
                            "
                            class="h-auto border-2 border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
                        >
                            <x-lucide-trash-2 />
                            Excluir
                        </x-primary-button>
                        <x-primary-button
                            type="submit"
                            class="border-2 border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
                        >
                            <x-lucide-check />
                            Salvar
                        </x-primary-button>
                    </div>
                </x-app-modal>

                <x-app-modal
                    name="delete-class"
                    title="Exclusão"
                    :action="route('school-classes.destroy', $schoolClass)"
                >
                    @method ('DELETE')

                    <label for="bulk_password" class="text-sm font-medium text-secondary">
                        Confirme sua senha para excluir a Turma {{ $schoolClass->name }}
                    </label>

                    <x-password-input
                        id="bulk_password"
                        type="password"
                        name="password"
                        class="flex w-full items-center gap-small rounded-small border-2 border-border p-small text-text"
                        placeholder="Sua senha"
                    />

                    <div class="flex justify-between">
                        <x-primary-button
                            type="button"
                            @click="open = false"
                            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                        >
                            <x-lucide-x />
                            Cancelar
                        </x-primary-button>
                        <x-primary-button
                            type="submit"
                            class="bg-danger text-text-white hover:bg-danger-hover"
                        >
                            <x-lucide-trash-2 />
                            Excluir
                        </x-primary-button>
                    </div>
                </x-app-modal>

                <x-backdrop
                    x-show="confirmUserRemove"
                    x-cloak
                    @keydown.escape.window="confirmUserRemove = false"
                >
                    @php
                        $removeUserBaseAction = route('school-classes.remove-user', [$schoolClass, '__USER_ID__']);
                    @endphp
                    <x-form-modal
                        method="POST"
                        x-bind:action="'{{ $removeUserBaseAction }}'.replace('__USER_ID__', userToRemove)"
                        @click.outside="confirmUserRemove = false"
                    >
                        @csrf
                        @method ('DELETE')

                        <x-close-button @click="confirmUserRemove = false" />

                        <x-form-modal-title>Remover usuário</x-form-modal-title>

                        <label for="bulk_password2" class="text-sm font-medium text-secondary">
                            Confirme sua senha para remover o usuário
                            <span x-text="userNameToRemove" class="font-semibold capitalize"></span>
                            <span class="font-semibold"> da Turma {{ $schoolClass->name }} </span>
                        </label>

                        <x-password-input
                            id="bulk_password2"
                            type="password"
                            name="password"
                            class="flex w-full items-center gap-small rounded-small border-2 border-border p-small text-text"
                            placeholder="Sua senha"
                        />

                        <div class="flex justify-between">
                            <x-primary-button
                                type="submit"
                                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                            >
                                Confirmar
                            </x-primary-button>
                            <x-primary-button
                                type="button"
                                @click="confirmUserRemove = false"
                                class="border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
                            >
                                Cancelar
                            </x-primary-button>
                        </div>
                    </x-form-modal>
                </x-backdrop>

                <x-backdrop
                    x-show="removeSelectedModal"
                    x-cloak
                    class=""
                    @keydown.escape.window="removeSelectedModal = false"
                >
                    <x-form-modal
                        method="POST"
                        {{-- action="{{ route('') }}" --}}
                        {{--
                            Insira a rota em action para remover múltiplos.
                            Utilize um método semelhante ao de user.destroyMultiples, da UserManangementController,
                            que usa um array x-data de ids de usuários, presente na div global desta página.
                            A estrutura está quando pronta. Lembre-se de trocar o termo "destroy" por "remove".
                            Passe intruções após finalizar para eventuais ajustes.
                        --}}
                        @click.outside="removeSelectedModal = false"
                        onsubmit="return confirm('Remover os usuários selecionados?');"
                    >
                        @csrf
                        @method ('DELETE')

                        <x-close-button @click="removeSelectedModal = false" />

                        <x-form-modal-title>Remoção de Usuários</x-form-modal-title>

                        <template x-for="id in selected" :key="id">
                            <input type="hidden" name="ids[]" :value="id" />
                        </template>

                        <label for="bulk-password" class="text-sm font-medium text-secondary">
                            Confirme sua senha para remover
                            <span
                                x-text="selected.length + ' usuário(s) selecionado(s)'"
                                class="font-semibold"
                            ></span>
                            <span class="font-semibold">da Turma {{ $schoolClass->name }}</span>
                        </label>
                        <x-password-input
                            id="bulk-password"
                            type="password"
                            name="password"
                            class="flex w-full items-center gap-small rounded-small border-2 border-border p-small text-text"
                            placeholder="Sua senha"
                        />

                        <div class="flex justify-between">
                            <x-primary-button
                                type="button"
                                @click="removeSelectedModal = false"
                                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                            >
                                <x-lucide-x />
                                Cancelar
                            </x-primary-button>
                            <x-primary-button
                                type="submit"
                                class="border-danger-hover bg-danger text-text-white hover:bg-danger-hover"
                            >
                                <x-lucide-user-minus />
                                Remover selecionados
                            </x-primary-button>
                        </div>
                    </x-form-modal>
                </x-backdrop>

                <x-backdrop
                    x-show="addMembersModal"
                    x-cloak
                    @keydown.escape.window="addMembersModal = false"
                >
                    <div
                        class="[&>*:not(.keep-auto)]:w-full relative flex max-h-160 min-h-120 w-full max-w-3xl flex-col items-center gap-regular rounded-large bg-bg-secondary p-large shadow-md transition-all"
                        @click.outside="addMembersModal = false"
                    >
                        <x-close-button @click="addMembersModal = false" />

                        <x-form-modal-title>Adicionar Alunos à Turma</x-form-modal-title>

                        <x-form-info>
                            Selecione os alunos da Etec que você deseja vincular à turma
                            <strong>{{ $schoolClass->name }}</strong>.
                        </x-form-info>

                        {{-- Filtros do modal --}}
                        <div class="flex items-center gap-regular">
                            <div class="flex-1">
                                <x-text-input
                                    placeholder="Pesquisar Aluno (Nome, RM ou Turma)"
                                    type="text"
                                    id="modal-member-search"
                                    x-model="modalSearch"
                                >
                                    <x-slot name="icon">
                                        <x-lucide-user-search class="shrink-0" />
                                    </x-slot>
                                    <x-slot
                                        name="clear"
                                        type="button"
                                        x-show="modalSearch"
                                        x-cloak
                                        @click="modalSearch = ''"
                                    >
                                        <x-lucide-x />
                                    </x-slot>
                                </x-text-input>
                            </div>
                            <div class="w-56 shrink-0">
                                <x-class-content.select
                                    id="modal-grade-filter"
                                    placeholder="Todas as séries"
                                    :search="false"
                                    x-on:change="modalGradeFilter = $event.target.value"
                                >
                                    @foreach ($grades as $grade)
                                        <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                                    @endforeach
                                </x-class-content.select>
                            </div>
                        </div>

                        <form
                            method="POST"
                            action="{{ route('users.add-to-classMultiple') }}"
                            class="flex min-h-0 flex-1 flex-col gap-regular"
                        >
                            @csrf
                            <input
                                type="hidden"
                                name="school_class_id"
                                value="{{ $schoolClass->id }}"
                            />

                            {{-- Lista de alunos disponíveis (mesmo padrão da lista de membros) --}}
                            <div
                                class="grid min-h-0 flex-1 grid-cols-[auto_auto_1fr_auto] grid-rows-[auto_auto_minmax(0,1fr)_auto] rounded-regular border border-border"
                            >
                                {{-- Faixa de seleção --}}
                                <div
                                    class="col-span-full flex items-center justify-between gap-smaller p-regular"
                                >
                                    <div class="flex items-center gap-smaller">
                                        @foreach ([
                                                ['select-all', 'Selecionar todos', 'selectAllAvailable()'],
                                                ['select-remove', 'Limpar seleção', 'clearAvailable()'],
                                                ['select-invert', 'Inverter seleção', 'invertAvailable()']
                                            ]
                                            as [$icon, $label, $action])
                                            <x-primary-button
                                                type="button"
                                                class="group/tooltip relative rounded-small border-2 border-border bg-bg-primary p-small hover:bg-bg-primary-hover"
                                                x-on:click="{{ $action }}"
                                            >
                                                <x-dynamic-component
                                                    :component="'icons.' . $icon"
                                                />
                                                <x-tooltip>{{ $label }}</x-tooltip>
                                            </x-primary-button>
                                        @endforeach
                                    </div>

                                    <label
                                        class="flex cursor-pointer items-center gap-small text-sm text-secondary hover:text-text"
                                    >
                                        <x-class-content.checkbox x-model="modalOnlyWithoutClass" />
                                        <span>Apenas alunos sem turma</span>
                                    </label>
                                </div>

                                {{-- Cabeçalho --}}
                                <div
                                    class="col-span-full grid grid-cols-subgrid items-center gap-smaller bg-(--color-school-class-bg) p-smaller"
                                >
                                    <span></span>
                                    <span></span>
                                    <span
                                        class="px-regular py-small text-sm font-semibold text-secondary"
                                    >
                                        Aluno
                                    </span>
                                    <span
                                        class="px-regular py-small text-sm font-semibold text-secondary"
                                    >
                                        Turma
                                    </span>
                                </div>

                                {{-- Linhas --}}
                                <div
                                    class="col-span-full grid grid-cols-subgrid content-start overflow-y-auto"
                                >
                                    @foreach (collect($availableStudentsData)->where('already_in_class', false) as $student)
                                        <label
                                            x-show="visibleIds.has({{ $student['id'] }})"
                                            class="col-span-full grid cursor-pointer grid-cols-subgrid items-center gap-smaller border-t border-t-border p-smaller transition-colors hover:bg-bg-secondary-hover"
                                        >
                                            <span class="flex items-center justify-center px-small">
                                                <x-class-content.checkbox
                                                    name="usuarios[]"
                                                    value="{{ $student['id'] }}"
                                                    x-model.number="addSelected"
                                                />
                                            </span>

                                            <x-avatar :name="$student['name']" />

                                            <span class="flex flex-col justify-center p-regular">
                                                <span
                                                    class="font-medium"
                                                    >{{ $student['name'] }}</span
                                                >
                                                <x-secondary-text
                                                    >RM {{ $student['rm'] }}</x-secondary-text
                                                >
                                            </span>

                                            <span class="flex items-center px-regular">
                                                <span
                                                    @class ([
                                                        'rounded-full px-small text-xs font-medium',
                                                        'bg-secondary/15 text-secondary' => $student['class_name'] === 'Sem turma',
                                                        'bg-accent/15 text-accent' => $student['class_name'] !== 'Sem turma'
                                                    ])
                                                >
                                                    {{ $student['class_name'] }}
                                                </span>
                                            </span>
                                        </label>
                                    @endforeach

                                    <div
                                        x-show="visibleIds.size === 0"
                                        x-cloak
                                        class="col-span-full border-t border-t-border p-regular"
                                    >
                                        <p class="text-secondary">Nenhum aluno disponível encontrado com os filtros aplicados.</p>
                                    </div>
                                </div>

                                {{-- Rodapé da lista --}}
                                <div
                                    class="col-span-full rounded-b-regular border-t border-t-border px-regular py-small text-sm text-secondary"
                                >
                                    <strong class="text-text" x-text="addSelected.length"></strong>
                                    <span
                                        x-text="
                                            addSelected.length === 1
                                                ? 'selecionado'
                                                : 'selecionados'
                                        "
                                    ></span>
                                </div>
                            </div>

                            {{-- Rodapé do modal --}}
                            <div class="flex items-center justify-between gap-regular">
                                <x-primary-link
                                    :href="route('users.index')"
                                    class="border-2 border-border bg-bg-secondary text-text hover:bg-bg-secondary-hover"
                                >
                                    <span>Ir para Usuários</span>
                                    <x-lucide-square-arrow-out-up-right class="size-4 stroke-3" />
                                </x-primary-link>

                                <div class="flex items-center gap-small">
                                    <x-primary-button
                                        type="button"
                                        @click="addMembersModal = false"
                                        class="border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                                    >
                                        <x-lucide-x />
                                        Cancelar
                                    </x-primary-button>

                                    <x-primary-button
                                        type="submit"
                                        class="border-2 disabled:cursor-not-allowed"
                                        x-bind:class="
                                            addSelected.length > 0
                                                ? 'border-accent-hover bg-accent text-text-white hover:bg-accent-hover'
                                                : 'border-border bg-bg-primary-disabled text-text-disabled'
                                        "
                                        x-bind:disabled="addSelected.length === 0"
                                    >
                                        <x-lucide-user-plus />
                                        <span>Adicionar</span>
                                    </x-primary-button>
                                </div>
                            </div>
                        </form>
                    </div>
                </x-backdrop>
            </div>
        @endif

        <x-class-content.delete-modal />

        <x-card class="flex flex-col gap-regular">
            <div class="flex gap-regular">
                <div class="flex items-center">
                    <div
                        class="flex size-16 items-center justify-center rounded-small bg-(--color-school-class-bg) p-regular text-(--color-school-class)"
                    >
                        <x-dynamic-component
                            :component="'lucide-' . $schoolClass->icon->code"
                            class="size-8"
                        />
                    </div>
                </div>
                <div class="flex flex-1 flex-col">
                    <h2 class="text-2xl font-semibold">{{ $schoolClass->name }}</h2>
                    <h2 class="flex-1 text-xl font-medium text-secondary">
                        {{ $schoolClass->etec->name }}
                    </h2>
                </div>
                @if (auth()->user()->role === \App\Enums\Role::Coordenador)
                    <div>
                        <x-primary-button
                            type="button"
                            @click="$dispatch('open-modal', { name: 'edit-class' })"
                            class="h-auto border-2 border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                        >
                            <x-lucide-settings />
                            Opções
                        </x-primary-button>
                    </div>
                @endif
            </div>
            <div class="flex items-center gap-small">
                <button
                    @click="section = 'disciplinesSection'"
                    class="flex items-center gap-smaller text-left text-sm/tight font-medium text-secondary hover:text-(--color-school-class)"
                >
                    <x-lucide-book-marked class="size-4" />
                    {{
                        trans_choice(
                            '{0} Nenhuma disciplina|{1} :count disciplina|[2,*] :count disciplinas',
                            $classContent['classDisciplines']->count(),
                        )
                    }}
                </button>
                <x-dot />
                <button
                    @click="section = 'membersSection'"
                    class="flex items-center gap-smaller text-left text-sm/tight font-medium text-secondary hover:text-(--color-school-class)"
                >
                    <x-lucide-users class="size-4" />
                    {{
                        trans_choice(
                            '{0} Nenhum membro|{1} :count membro|[2,*] :count membros',
                            $schoolClass->teachers->unique('id')->count() + $schoolClass->students->count(),
                        )
                    }}
                </button>
            </div>
        </x-card>
        <x-card class="flex flex-col gap-regular">
            <div
                class="flex gap-regular *:flex *:flex-1 *:gap-small *:rounded-t-regular *:border-b-4 *:p-regular *:text-center *:font-semibold *:uppercase *:hover:bg-bg-tertiary-hover"
            >
                <button
                    @click="section = 'disciplinesSection'"
                    :class="section == 'disciplinesSection'
                        ? 'border-b-(--color-school-class) text-text'
                        : 'border-b-border text-secondary'"
                    class="transition-colors duration-200"
                >
                    <x-lucide-book-marked
                        x-bind:class="
                            section == 'disciplinesSection'
                                ? 'text-(--color-school-class)'
                                : 'text-secondary'
                        "
                        class="transition-colors duration-200"
                    />
                    Disciplinas
                </button>
                <button
                    @click="section = 'activitiesSection'"
                    :class="section == 'activitiesSection'
                        ? 'border-b-(--color-school-class) text-text'
                        : 'border-b-border text-secondary'"
                    class="transition-colors duration-200"
                >
                    <x-lucide-notebook
                        x-bind:class="
                            section == 'activitiesSection'
                                ? 'text-(--color-school-class)'
                                : 'text-secondary'
                        "
                        class="transition-colors duration-200"
                    />
                    Atividades
                </button>
                <button
                    @click="section = 'announcementsSection'"
                    :class="section == 'announcementsSection'
                        ? 'border-b-(--color-school-class) text-text'
                        : 'border-b-border text-secondary'"
                    class="transition-colors duration-200"
                >
                    <x-lucide-message-square-text
                        x-bind:class="
                            section == 'announcementsSection'
                                ? 'text-(--color-school-class)'
                                : 'text-secondary'
                        "
                        class="transition-colors duration-200"
                    />
                    Comunicados
                </button>
                <button
                    @click="section = 'membersSection'"
                    :class="section == 'membersSection'
                        ? 'border-b-(--color-school-class) text-text'
                        : 'border-b-border text-secondary'"
                    class="transition-colors duration-200"
                >
                    <x-lucide-users
                        x-bind:class="
                            section == 'membersSection'
                                ? 'text-(--color-school-class)'
                                : 'text-secondary'
                        "
                        class="transition-colors duration-200"
                    />
                    Membros
                </button>
            </div>

            @include ('class-content.sections.disciplines')
            @include ('class-content.sections.activities')
            @include ('class-content.sections.announcements')
            @include ('class-content.sections.members')
        </x-card>
    </div>

    {{-- @forelse ($schoolClass->users as $usuario)
        <tr class="border-b">
            <td class="p-3">{{ $usuario->name }}</td>
            <td class="p-3">{{ $usuario->role->value }}</td>
        </tr>
    @empty
        <tr>
            <td class="p-3 text-gray-500" colspan="3">
                Nenhum membro nesta turma ainda.
            </td>
        </tr>
    @endforelse --}}
    @push ('scripts')
        <script>
            $(function () {
                [
                    'course_id',
                    'grade_id',
                    'shift_id',
                    'color_id',
                    'modal-grade-filter',
                    'activity-discipline-filter',
                ].forEach((id) => {
                    const el = document.getElementById(id);
                    if (el) {
                        new Choices(el, {
                            searchEnabled: id !== 'activity-discipline-filter',
                            itemSelectText: '',
                            shouldSort: false,
                        });
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
