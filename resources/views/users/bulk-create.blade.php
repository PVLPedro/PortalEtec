<x-app-layout>
    <style>
        :root {
            --color-school-class: var(--color-accent);
            --color-school-class-bg: var(--color-accent-bg);
        }
    </style>

    <div
        class="flex size-full flex-col gap-regular *:w-full"
        x-data="{
            section: '{{ $results ? 'resultsSection' : 'classStudentsSection' }}',
            max: {{ $maxRows }},
            rows: @js(array_values(old('students', [['rm' => '', 'name' => '']]))),
            skipped: 0,
            importError: '',
            sessionLost: false,
            draftKey: 'bulk-students-draft',
            init() {
                const hasOld = {{ old('students') ? 'true' : 'false' }};
                const hasResults = {{ $results ? 'true' : 'false' }};

                if (hasResults) {
                    try { sessionStorage.removeItem(this.draftKey); } catch (err) {}
                } else if (!hasOld) {
                    try {
                        const draft = JSON.parse(sessionStorage.getItem(this.draftKey) || 'null');
                        if (Array.isArray(draft) && draft.length) this.rows = draft.slice(0, this.max);
                    } catch (err) {}
                }

                this.$watch('rows', (value) => {
                    try { sessionStorage.setItem(this.draftKey, JSON.stringify(value)); } catch (err) {}
                });

                setInterval(() => this.keepAlive(), 300000);
                document.addEventListener('visibilitychange', () => {
                    if (!document.hidden) this.keepAlive();
                });
            },
            async keepAlive() {
                try {
                    const res = await fetch('{{ route('session.keep-alive') }}', {
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) {
                        this.sessionLost = true;
                        return;
                    }
                    const data = await res.json();
                    document.querySelectorAll('input[name=_token]').forEach((i) => (i.value = data.token));
                    this.sessionLost = false;
                } catch (err) {}
            },
            add() {
                if (this.rows.length < this.max) this.rows.push({ rm: '', name: '' });
            },
            remove(i) {
                this.rows.splice(i, 1);
                if (this.rows.length === 0) this.add();
            },
            paste(e, i) {
                const text = e.clipboardData.getData('text');
                if (!text.includes('\n') && !text.includes('\t')) return;
                e.preventDefault();
                const lines = text.split(/\r?\n/).filter((l) => l.trim() !== '');
                lines.forEach((line, k) => {
                    const target = i + k;
                    if (target >= this.max) return;
                    if (!this.rows[target]) this.rows.push({ rm: '', name: '' });
                    const parts = line.split('\t');
                    this.rows[target].rm = (parts.shift() ?? '').trim();
                    this.rows[target].name = parts.join(' ').trim();
                });
            },
            async importFile(e) {
                const file = e.target.files[0];
                if (!file) return;
                this.importError = '';
                this.skipped = 0;
                try {
                    const buffer = await file.arrayBuffer();
                    const workbook = XLSX.read(buffer, { type: 'array' });
                    const sheet = workbook.Sheets[workbook.SheetNames[0]];
                    const data = XLSX.utils.sheet_to_json(sheet, { header: 1, raw: false, defval: '' });
                    const parsed = data
                        .map((r) => ({ rm: String(r[0] ?? '').trim(), name: String(r[1] ?? '').trim() }))
                        .filter((r) => r.rm || r.name);
                    if (parsed.length && !/^\d{7}$/.test(parsed[0].rm)) parsed.shift();
                    this.skipped = Math.max(0, parsed.length - this.max);
                    this.rows = parsed.slice(0, this.max);
                    if (this.rows.length === 0) {
                        this.add();
                        this.importError = 'Nenhuma linha encontrada na planilha.';
                    }
                } catch (err) {
                    this.importError = 'Não foi possível ler o arquivo.';
                }
                e.target.value = '';
            },
        }"
    >
        <div class="flex items-center gap-regular">
            <x-back-link />
            <h2 class="flex-1 text-xl font-semibold">Cadastrar Alunos em Lote</h2>
        </div>

        <p
            x-show="sessionLost"
            x-cloak
            class="rounded-small bg-danger/15 p-regular text-danger"
        >
            Sua sessão expirou. Abra o sistema em outra aba, entre novamente e volte aqui para criar
            os alunos, sem recarregar esta página.
        </p>

        {{-- Turma + planilha --}}
        <x-card class="grid gap-regular md:grid-cols-2">
            <div class="flex flex-col gap-smaller">
                <x-input-label for="turma"> Turma </x-input-label>
                <x-class-content.select
                    id="turma"
                    placeholder="Sem turma por enquanto"
                    x-on:change="window.location = '{{ route('students.bulk.create') }}' + ($event.target.value ? '?turma=' + $event.target.value : '')"
                >
                    @foreach ($classes as $class)
                        <option value="{{ $class->id }}" @selected ($selected?->id === $class->id)>
                            {{ $class->name }}
                        </option>
                    @endforeach
                </x-class-content.select>
                <x-form-info>
                    Os alunos criados abaixo entram na turma escolhida. Para rever as senhas depois,
                    escolha a mesma turma novamente.
                </x-form-info>
                <x-input-error :messages="$errors->get('school_class_id')" />
            </div>

            <div class="flex flex-col gap-smaller">
                <x-input-label for="planilha"> Planilha de alunos </x-input-label>
                <label
                    for="planilha"
                    class="flex w-fit cursor-pointer items-center justify-center gap-small rounded-small border-2 border-border bg-bg-primary p-small text-sm font-semibold tracking-wide text-text uppercase hover:bg-bg-primary-hover"
                >
                    <x-lucide-file-spreadsheet />
                    Importar planilha (.xlsx ou .csv)
                </label>
                <input
                    id="planilha"
                    type="file"
                    accept=".xlsx,.xls,.csv"
                    class="sr-only"
                    @change="importFile($event)"
                />
                <x-form-info>
                    Coluna A: RM. Coluna B: Nome. A primeira linha pode ser o cabeçalho. Você confere
                    os dados abaixo antes de criar.
                </x-form-info>
                <p x-show="skipped > 0" x-cloak class="text-sm text-danger">
                    <span x-text="skipped"></span> linha(s) ficaram de fora: o limite é de
                    {{ $maxRows }} por vez.
                </p>
                <p x-show="importError" x-cloak class="text-sm text-danger" x-text="importError"></p>
            </div>
        </x-card>

        {{-- Cadastro --}}
        <x-card class="flex flex-col gap-regular">
            <h2 class="text-lg font-semibold">Alunos a Cadastrar</h2>

            <x-input-error :messages="$errors->get('students')" />
            <x-input-error :messages="collect($errors->get('students.*'))->flatten()->all()" />

            <form
                method="POST"
                action="{{ route('students.bulk.store') }}"
                class="flex flex-col gap-regular"
            >
                @csrf

                <input type="hidden" name="school_class_id" value="{{ $selected?->id }}" />

                <x-class-content.list
                    columns="grid-cols-[auto_minmax(0,1fr)_minmax(0,2fr)_auto]"
                    :headers="['', 'RM', 'Nome', '']"
                    :filterable="false"
                >
                    <template x-for="(row, i) in rows" :key="i">
                        <div
                            class="group col-span-full grid grid-cols-subgrid items-center gap-smaller border-t border-t-border p-smaller"
                        >
                            <x-class-content.icon-box icon="user-plus" />

                            <x-text-input
                                type="text"
                                inputmode="numeric"
                                maxlength="7"
                                placeholder="RM"
                                aria-label="RM"
                                x-model="row.rm"
                                x-bind:name="'students[' + i + '][rm]'"
                                x-on:paste="paste($event, i)"
                            />

                            <x-text-input
                                type="text"
                                placeholder="Nome completo"
                                aria-label="Nome completo"
                                x-model="row.name"
                                x-bind:name="'students[' + i + '][name]'"
                            />

                            <x-class-content.icon-action
                                icon="trash-2"
                                tone="danger"
                                label="Remover linha"
                                x-on:click="remove(i)"
                            />
                        </div>
                    </template>
                </x-class-content.list>

                <div class="flex items-center justify-between gap-regular">
                    <div class="flex items-center gap-regular">
                        <x-primary-button
                            type="button"
                            @click="add()"
                            x-bind:disabled="rows.length >= max"
                            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-lucide-plus />
                            Adicionar linha
                        </x-primary-button>
                        <x-secondary-text x-text="rows.length + ' de ' + max + ' linhas'" />
                    </div>

                    <x-primary-button
                        type="submit"
                        class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
                    >
                        <x-lucide-user-plus />
                        Criar alunos
                    </x-primary-button>
                </div>
            </form>
        </x-card>

        {{-- Códigos (senhas iniciais): resultado do cadastro ou lista da turma escolhida --}}
        @if ($results)
            @php
                $resultRows = collect($results)->values();
                $created = $resultRows->where('status', 'Cadastrado')->count();
                $failed = $resultRows->count() - $created;

                $search = $resultRows->map(
                    fn($r) => implode(' ', [$r['rm'], $r['name'], $r['status']]),
                );
            @endphp

            <x-card class="flex flex-col gap-regular">
                <x-class-content.section id="resultsSection" :items="$search">
                    <x-form-info>
                        {{ $created }} aluno(s) criado(s) com sucesso
                        @if ($failed > 0)
                            e {{ $failed }} com erro
                        @endif
                        . Anote ou baixe as senhas agora: este quadro some ao sair da tela. Depois,
                        escolha a turma para rever a lista.
                    </x-form-info>

                    <x-class-content.toolbar
                        title="Alunos Cadastrados"
                        icon="user-search"
                        search-id="result-search"
                        placeholder="Pesquisar Aluno (RM, Nome ou Situação)"
                        :create="['href' => route('students.bulk.csv'), 'label' => 'Baixar CSV', 'icon' => 'download']"
                    />

                    <x-class-content.pagination
                        color="--color-accent"
                        label="Alunos"
                        empty-text="Nenhum aluno"
                    />

                    <x-class-content.list
                        columns="grid-cols-[auto_1fr_auto_auto]"
                        :headers="['', 'Aluno', 'Senha inicial', 'Situação']"
                        empty="Nenhum aluno cadastrado."
                        no-results="Nenhum aluno encontrado com os termos pesquisados."
                    >
                        @foreach ($resultRows as $r)
                            <x-class-content.list-row :index="$loop->index" :expand-column="false">
                                <x-avatar :name="$r['name']" class="ml-small" />

                                <div class="flex flex-col justify-center p-regular">
                                    <span class="font-medium">{{ $r['name'] }}</span>
                                    <x-secondary-text>RM {{ $r['rm'] }}</x-secondary-text>
                                </div>

                                <div class="flex items-center p-regular font-mono">
                                    {{ $r['password'] ?? '—' }}
                                </div>

                                <x-slot name="actions">
                                    <span
                                        @class([
                                            'mr-regular rounded-full px-small text-xs font-medium',
                                            'bg-accent/15 text-accent' => $r['status'] === 'Cadastrado',
                                            'bg-danger/15 text-danger' => $r['status'] !== 'Cadastrado'
                                        ])
                                    >
                                        {{ $r['status'] }}
                                    </span>
                                </x-slot>
                            </x-class-content.list-row>
                        @endforeach
                    </x-class-content.list>
                </x-class-content.section>
            </x-card>
        @elseif ($selected)
            @php
                $search = $classStudents->map(
                    fn($s) => implode(' ', [$s->rm, $s->name, $s->initial_password]),
                );

                $csv = $classStudents->isNotEmpty()
                    ? [
                        'href' => route('students.bulk.csv', ['turma' => $selected->id]),
                        'label' => 'Baixar CSV da turma',
                        'icon' => 'download',
                    ]
                    : null;
            @endphp

            <x-card class="flex flex-col gap-regular">
                <x-class-content.section id="classStudentsSection" :items="$search">
                    <x-class-content.toolbar
                        :title="$selected->name . ': ' . $classStudents->count() . ' aluno(s)'"
                        icon="user-search"
                        search-id="class-student-search"
                        placeholder="Pesquisar Aluno (RM ou Nome)"
                        :create="$csv"
                    />

                    <x-class-content.pagination
                        color="--color-accent"
                        label="Alunos"
                        empty-text="Nenhum aluno"
                    />

                    <x-class-content.list
                        columns="grid-cols-[auto_1fr_auto_auto]"
                        :headers="['', 'Aluno', 'Senha inicial', '']"
                        empty="Nenhum aluno nesta turma ainda."
                        no-results="Nenhum aluno encontrado com os termos pesquisados."
                    >
                        @foreach ($classStudents as $student)
                            <x-class-content.list-row :index="$loop->index" :expand-column="false">
                                <x-avatar :name="$student->name" class="ml-small" />

                                <div class="flex flex-col justify-center p-regular">
                                    <span class="font-medium">{{ $student->name }}</span>
                                    <x-secondary-text>RM {{ $student->rm }}</x-secondary-text>
                                </div>

                                <div class="flex items-center p-regular font-mono">
                                    {{ $student->initial_password ?? '—' }}
                                </div>
                            </x-class-content.list-row>
                        @endforeach
                    </x-class-content.list>
                </x-class-content.section>
            </x-card>
        @endif
    </div>

    @push ('scripts')
        <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    @endpush
</x-app-layout>