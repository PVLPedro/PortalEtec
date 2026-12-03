<x-app-layout>
    <style>
        :root {
            --color-school-class: var(--color-accent);
            --color-school-class-bg: var(--color-accent-bg);
        }
    </style>

    <div
        x-data="{
            {{-- a lista (users.partials.table) usa o estado de <x-class-content.section>, que espera `section` --}}
            section: 'usersSection',
            selectionMode: false,
            selected: [],
            addModal: false,
            schoolClassModal: false,
            deleteSelectedModal: false,
            confirmContentDelete: false,
            contentDeleteAction: '',
            contentDeleteName: '',
            userToAdd: 0,
            userRoleToAdd: 'role',
            userNameToAdd: 'name',
            bulkClass: '',
            singleClass: '',
            get bulkNewClassUrl() {
                return '{{ route('school-classes.create') }}?' + this.selected.map((id) => 'usuarios[]=' + id).join('&');
            },
            get singleNewClassUrl() {
                return '{{ route('school-classes.create') }}?usuarios[]=' + this.userToAdd;
            },
            role_id: '',
            rm: '',
            school_class_id: '',
            grade_id: '',
            course_id: '',
            async filtrar() {
                const params = new URLSearchParams({
                    role: this.role_id,
                    rm: this.rm,
                    school_class_id: this.school_class_id,
                    grade_id: this.grade_id,
                    course_id: this.course_id,
                });
                const resposta = await fetch(`{{ route('users.filtrar') }}?${params}`);
                document.getElementById('tabela-usuarios').innerHTML = await resposta.text();
                // quem saiu da lista não pode continuar selecionado (evita excluir às cegas)
                this.selected = [];
            },
        }"
        class="flex size-full flex-col gap-regular *:w-full"
    >
        <div id="modals" class="contents">
            @include ('users.partials.modals')
        </div>

        <x-class-content.delete-modal />

        <div class="flex items-center gap-regular">
            <h2 class="flex-1 text-xl font-semibold">Usuários</h2>
        </div>

        @if (session('status'))
            <div class="rounded-small bg-accent-bg p-regular text-accent">
                {{ session('status') }}
            </div>
        @endif

        @error ('password')
            <div class="rounded-small bg-danger/15 p-regular text-danger">{{ $message }}</div>
        @enderror

        <x-card class="flex flex-col gap-regular">
            <h3 class="text-lg font-semibold">Filtros</h3>

            <div class="grid grid-cols-[repeat(auto-fit,minmax(14rem,1fr))] gap-regular">
                <div class="flex flex-col gap-smaller">
                    <x-input-label for="role" value="Tipo de Usuário" />
                    <x-class-content.select
                        id="role"
                        placeholder="Todos os cargos"
                        :search="false"
                        x-on:change="role_id = $event.target.value; filtrar()"
                    >
                        <option value="aluno">Aluno</option>
                        <option value="professor">Professor</option>
                        <option value="coordenador">Coordenador</option>
                    </x-class-content.select>
                </div>

                <div class="flex flex-col gap-smaller">
                    <x-input-label for="school-class" value="Turma pertencente" />
                    <x-class-content.select
                        id="school-class"
                        placeholder="Todas as turmas"
                        x-on:change="school_class_id = $event.target.value; filtrar()"
                    >
                        @foreach ($schoolClasses as $schoolClass)
                            <option value="{{ $schoolClass->id }}">{{ $schoolClass->name }}</option>
                        @endforeach
                    </x-class-content.select>
                </div>

                <div class="flex flex-col gap-smaller">
                    <x-input-label for="course" value="Curso designado" />
                    <x-class-content.select
                        id="course"
                        placeholder="Todos os cursos"
                        x-on:change="course_id = $event.target.value; filtrar()"
                    >
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}">{{ $course->name }}</option>
                        @endforeach
                    </x-class-content.select>
                </div>

                <div class="flex flex-col gap-smaller">
                    <x-input-label for="grade" value="Série" />
                    <x-class-content.select
                        id="grade"
                        placeholder="Todas as séries"
                        x-on:change="grade_id = $event.target.value; filtrar()"
                    >
                        @foreach ($grades as $grade)
                            <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                        @endforeach
                    </x-class-content.select>
                </div>

                <div class="flex flex-col gap-smaller">
                    <x-input-label for="rm" value="RM do Aluno" />
                    <x-text-input
                        id="rm"
                        type="text"
                        inputmode="numeric"
                        maxlength="7"
                        placeholder="RM"
                        x-model="rm"
                        x-on:input.debounce.400ms="filtrar()"
                    >
                        <x-slot name="icon">
                            <x-lucide-hash />
                        </x-slot>
                    </x-text-input>
                </div>
            </div>
        </x-card>

        <x-card id="tabela-usuarios" class="flex flex-col gap-regular">
            @include ('users.partials.table', ['usuarios' => $usuarios])
        </x-card>
    </div>
</x-app-layout>
