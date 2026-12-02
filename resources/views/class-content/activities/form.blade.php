@php
    $deadlineValue = old('deadline', $activity?->deadline?->format('Y-m-d\TH:i'));
    $deadlineHour = $deadlineValue ? substr($deadlineValue, 11, 2) : '';
    $deadlineMinute = $deadlineValue ? substr($deadlineValue, 14, 2) : '';

    $commentsEnabled = session()->hasOldInput()
        ? old('comments_enabled') !== null
        : (bool) ($activity?->comments_enabled ?? true);

    $existingFiles = $activity
        ? $activity->files
            ->map(
                fn($file) => [
                    'id' => $file->id,
                    'name' => $file->original_name,
                    'size' => $file->size,
                    'url' => route('class.activities.files.download', $file),
                ],
            )
            ->values()
        : collect();

    $fieldClasses =
        'flex w-full items-center gap-small rounded-small border border-border p-small text-text';
@endphp

<x-class-content.page
    :school-class="$schoolClass"
    section="atividades"
    :title="$activity ? 'Editar Atividade' : 'Nova Atividade ou Material'"
>
    <form
        method="POST"
        enctype="multipart/form-data"
        action="{{ $activity ? route('class.activities.update', [$schoolClass, $activity]) : route('class.activities.store', $schoolClass) }}"
        id="activity-form"
        class="grid grid-cols-2 gap-larger *:space-y-small"
        x-data="fileUploader({
                    maxFiles: {{ (int) $maxFiles }},
                    maxFileMb: {{ (int) $maxFileMb }},
                    existing: @js($existingFiles),
                    removed: @js(array_map('strval', (array) old('remove_files', []))),
                })"
    >
        @csrf
        @if ($activity)
            @method ('PUT')
        @endif

        <div>
            {{-- Disciplina --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label for="school_class_discipline_id"> Disciplina </x-input-label>
                <x-class-content.select
                    id="school_class_discipline_id"
                    name="school_class_discipline_id"
                    placeholder="Selecione uma disciplina"
                >
                    @foreach ($classDisciplines as $item)
                        <option
                            value="{{ $item->id }}"
                            @selected ((string) old(
                                    'school_class_discipline_id',
                                    $activity?->school_class_discipline_id
                                ) === (string) $item->id)
                        >
                            {{ $item->discipline->name }}
                        </option>
                    @endforeach
                </x-class-content.select>
                <x-input-error :messages="$errors->get('school_class_discipline_id')" />
            </div>

            {{-- Título --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label for="title"> Título </x-input-label>
                <x-text-input
                    id="title"
                    type="text"
                    name="title"
                    maxlength="120"
                    required
                    value="{{ old('title', $activity?->title) }}"
                />
                <x-input-error :messages="$errors->get('title')" />
            </div>

            {{-- Descrição --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label for="description"> Descrição </x-input-label>
                <textarea
                    id="description"
                    name="description"
                    rows="5"
                    maxlength="5000"
                    class="flex h-40 w-full resize-none rounded-small border-2 border-border bg-bg-input p-small text-text shadow-md outline-0 focus:border-accent"
                    >{{
                        old(
                            'description',
                            $activity?->description,
                        )
                    }}</textarea
                >
                <x-input-error :messages="$errors->get('description')" />
            </div>
        </div>

        <div>
            {{-- Data de entrega: calendário + hora + minutos => um único campo "deadline" --}}
            <div
                class="flex flex-col gap-smaller"
                x-data="deadlinePicker({ value: @js($deadlineValue ?? '') })"
                x-on:keydown.escape="open = false"
            >
                <x-input-label for="deadline-trigger"> Data de entrega </x-input-label>

                <input type="hidden" name="deadline" x-bind:value="value" />

                <div class="grid grid-cols-[1fr_auto_auto] items-start gap-small">
                    {{-- Data --}}
                    <div class="relative" x-on:click.outside="open = false">
                        <button
                            id="deadline-trigger"
                            type="button"
                            x-on:click="open = !open"
                            x-bind:aria-expanded="open"
                            class="flex w-full justify-between rounded-small border-2 border-border bg-bg-input p-small text-left text-text shadow-md outline-0 hover:bg-bg-primary-hover focus:border-accent"
                        >
                            <span class="flex items-center gap-small">
                                <x-lucide-calendar />
                                <span x-show="date" x-text="label"></span>
                                <span x-show="!date" class="text-secondary"
                                    >Sem data (material de apoio)</span
                                >
                            </span>
                            <x-lucide-chevron-down
                                class="transition-transform"
                                x-bind:class="open && 'rotate-180'"
                            />
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition.opacity.duration.100ms
                            class="absolute top-full left-0 z-20 mt-smaller w-full min-w-72 rounded-regular border-2 border-border bg-bg-input p-small shadow-md"
                        >
                            <div class="mb-small flex items-center justify-between">
                                <x-primary-button
                                    type="button"
                                    x-on:click="shiftMonth(-1)"
                                    aria-label="Mês anterior"
                                    class="border-transparent bg-bg-secondary text-text hover:bg-bg-secondary-hover"
                                >
                                    <x-lucide-chevron-left />
                                </x-primary-button>
                                <x-secondary-text
                                    class="font-semibold text-text"
                                    x-text="monthLabel"
                                />
                                <x-primary-button
                                    type="button"
                                    x-on:click="shiftMonth(1)"
                                    aria-label="Próximo mês"
                                    class="border-transparent bg-bg-secondary text-text hover:bg-bg-secondary-hover"
                                >
                                    <x-lucide-chevron-right />
                                </x-primary-button>
                            </div>

                            <div class="grid grid-cols-7 gap-1 text-center text-xs text-secondary">
                                <template x-for="(w, i) in weekdays" x-bind:key="i">
                                    <x-secondary-text x-text="w"></x-secondary-text>
                                </template>
                            </div>

                            <div class="mt-1 grid grid-cols-7 gap-1">
                                <template x-for="d in days" x-bind:key="d.iso">
                                    <button
                                        type="button"
                                        x-on:click="pick(d.iso)"
                                        x-text="d.day"
                                        class="aspect-square rounded-small text-sm transition-colors"
                                        x-bind:class="{
                                            'bg-accent font-semibold text-text-white hover:bg-accent-hover':
                                                d.iso === date,
                                            'hover:bg-bg-primary-hover': d.iso !== date,
                                            'text-secondary opacity-50':
                                                !d.inMonth && d.iso !== date,
                                            'border-2 border-accent':
                                                d.iso === todayIso && d.iso !== date,
                                        }"
                                    ></button>
                                </template>
                            </div>

                            <div
                                class="mt-small flex justify-between border-t border-border pt-small text-sm"
                            >
                                <x-primary-button
                                    type="button"
                                    x-on:click="clear()"
                                    class="border-border bg-bg-secondary text-text hover:bg-bg-secondary-hover"
                                >
                                    Limpar
                                </x-primary-button>
                                <x-primary-button
                                    type="button"
                                    x-on:click="goToday()"
                                    class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
                                >
                                    Hoje
                                </x-primary-button>
                            </div>
                        </div>
                    </div>

                    {{-- Hora e minutos: sem "name", só o hidden "deadline" é enviado --}}
                    <div class="w-24">
                        <select x-ref="hour" aria-label="Hora">
                            <option value="" placeholder>HH</option>
                            @for ($h = 0; $h < 24; $h++)
                                <option
                                    value="{{ sprintf('%02d', $h) }}"
                                    @selected ($deadlineHour === sprintf('%02d', $h))
                                >
                                    {{ sprintf('%02d', $h) }}
                                </option>
                            @endfor
                        </select>
                    </div>
                    <div class="w-24">
                        <select x-ref="minute" aria-label="Minutos">
                            <option value="" placeholder>MM</option>
                            @for ($m = 0; $m < 60; $m++)
                                <option
                                    value="{{ sprintf('%02d', $m) }}"
                                    @selected ($deadlineMinute === sprintf('%02d', $m))
                                >
                                    {{ sprintf('%02d', $m) }}
                                </option>
                            @endfor
                        </select>
                    </div>
                </div>

                <x-form-info>
                    Deixe sem data para publicar como material de apoio (exige pelo menos um
                    arquivo).
                </x-form-info>
                <x-input-error :messages="$errors->get('deadline')" />
            </div>

            {{-- Lado --}}
            <div class="flex flex-col gap-smaller">
                <x-input-label for="side_id"> Lado </x-input-label>
                <x-class-content.select id="side_id" name="side_id" placeholder="Todos os alunos">
                    @foreach ($sides as $side)
                        <option
                            value="{{ $side->id }}"
                            @selected ((string) old('side_id', $activity?->side_id) === (string) $side->id)
                        >
                            {{ $side->name }}
                        </option>
                    @endforeach
                </x-class-content.select>
                <x-form-info>Com um lado definido, só alunos desse lado acessam.</x-form-info>
                <x-input-error :messages="$errors->get('side_id')" />
            </div>

            {{-- Comentários: botão alternável (desligado = primary, ligado = accent) --}}
            <div x-data="{ enabled: @js($commentsEnabled) }" class="flex flex-col gap-smaller">
                <x-input-label for="comments_enabled"> Comentários </x-input-label>
                {{-- desabilitado => não é enviado, igual a um checkbox desmarcado --}}
                <input type="hidden" name="comments_enabled" value="1" x-bind:disabled="!enabled" />

                <x-primary-button
                    type="button"
                    x-on:click="enabled = !enabled"
                    x-bind:aria-pressed="enabled"
                    class="w-fit"
                    x-bind:class="
                        enabled
                            ? 'border-accent-hover bg-accent text-text-white hover:bg-accent-hover'
                            : 'border-border bg-bg-primary text-text hover:bg-bg-primary-hover'
                    "
                >
                    <span x-show="enabled" class="flex items-center gap-small">
                        <x-lucide-message-square />
                        Comentários habilitados
                    </span>
                    <span x-show="!enabled" x-cloak class="flex items-center gap-small">
                        <x-lucide-message-square-off />
                        Habilitar comentários
                    </span>
                </x-primary-button>
                <x-input-error :messages="$errors->get('comments_enabled')" />
            </div>
        </div>

        {{-- Novos arquivos --}}
        <div class="flex flex-col">
            <x-input-label value="Arquivos" />

            <div class="flex-1">
                <label
                    for="files"
                    class="flex cursor-pointer flex-col items-center gap-smaller rounded-regular border-2 border-dashed border-border bg-bg-input p-regular text-center transition-colors hover:bg-bg-primary-hover"
                    x-bind:class="dragging && 'border-accent bg-bg-primary-hover'"
                    x-on:dragover.prevent="dragging = true"
                    x-on:dragleave.prevent="dragging = false"
                    x-on:drop.prevent="onDrop($event)"
                >
                    <x-lucide-upload class="size-6 text-secondary" />
                    <span class="text-sm font-semibold">
                        {{
                            $activity
                                ? 'Adicionar arquivos'
                                : 'Escolher arquivos'
                        }}
                        <x-secondary-text>ou arraste até aqui</x-secondary-text>
                    </span>
                    <x-secondary-text>
                        Até {{ $maxFiles }} arquivos de {{ $maxFileMb }} MB cada.
                    </x-secondary-text>
                </label>

                <x-input-error
                    :messages="array_merge($errors->get('files'), collect($errors->get('files.*'))->flatten()->all())"
                />
            </div>

            <div class="space-y-small">
                <input
                    id="files"
                    type="file"
                    name="files[]"
                    multiple
                    class="sr-only"
                    x-ref="input"
                    x-on:change="onPick($event)"
                />

                <template
                    x-for="(file, index) in files"
                    x-bind:key="file.name + file.size + file.lastModified"
                >
                    <div
                        class="flex items-center gap-regular rounded-small border border-border bg-bg-input p-regular"
                    >
                        <x-lucide-file-text class="text-accent" />
                        <div class="flex min-w-0 flex-1 flex-col">
                            <span class="truncate text-sm font-medium" x-text="file.name"></span>
                            <span class="text-xs text-secondary" x-text="size(file.size)"></span>
                        </div>
                        <x-primary-button
                            type="button"
                            x-on:click="remove(index)"
                            aria-label="Remover arquivo da lista"
                            class="group/tooltip relative border-border bg-bg-secondary text-text hover:bg-bg-secondary-hover"
                        >
                            <x-lucide-x />
                            <x-tooltip> Remover </x-tooltip>
                        </x-primary-button>
                    </div>
                </template>

                <template x-for="error in errors" x-bind:key="error">
                    <p class="text-sm text-danger" x-text="error"></p>
                </template>
            </div>
        </div>

        {{-- Já anexados (só na edição). Vazio aqui com arquivos na tela "show" = problema no backend --}}
        <div>
            @if ($activity)
                <x-input-label value="Arquivos atuais" />
                <div class="space-y-small">
                    <p
                        x-show="existing.length === 0"
                        class="text-sm text-secondary"
                    >Nenhum arquivo anexado.</p>

                    <template x-for="file in existing" x-bind:key="file.id">
                        <div
                            class="flex items-center gap-regular rounded-small border border-border bg-bg-input p-regular"
                            x-bind:class="isRemoved(file.id) && 'opacity-50'"
                        >
                            <x-lucide-file-text class="shrink-0 text-secondary" />
                            <div class="flex min-w-0 flex-1 flex-col">
                                <a
                                    x-bind:href="file.url"
                                    x-text="file.name"
                                    class="truncate text-sm font-medium hover:underline"
                                    x-bind:class="isRemoved(file.id) && 'line-through'"
                                ></a>
                                <span
                                    class="text-xs text-secondary"
                                    x-text="size(file.size)"
                                ></span>
                            </div>
                            <x-primary-button
                                type="button"
                                x-on:click="toggleRemove(file.id)"
                                class="group/tooltip relative border-border bg-bg-secondary text-text hover:bg-bg-secondary-hover"
                                x-bind:class="isRemoved(file.id) ? 'text-accent' : 'text-danger'"
                            >
                                <span
                                    x-show="!isRemoved(file.id)"
                                    class="flex items-center gap-smaller"
                                >
                                    <x-lucide-trash-2 />
                                    <x-tooltip> Remover </x-tooltip>
                                </span>
                                <span
                                    x-show="isRemoved(file.id)"
                                    x-cloak
                                    class="flex items-center gap-smaller"
                                >
                                    <x-lucide-undo-2 />
                                    <x-tooltip> Desfazer </x-tooltip>
                                </span>
                            </x-primary-button>
                        </div>
                    </template>

                    <template x-for="id in removed" x-bind:key="id">
                        <input type="hidden" name="remove_files[]" x-bind:value="id" />
                    </template>

                    <div x-show="removed.length > 0" x-cloak class="flex flex-col gap-smaller">
                        <x-password-input
                            type="password"
                            name="password"
                            placeholder="Senha (necessária para remover arquivos)"
                            class="{{ $fieldClasses }}"
                        />
                        <x-input-error :messages="$errors->get('password')" />
                    </div>
                </div>
            @endif
        </div>

        <x-slot name="actions">
            <x-primary-link
                :href="route('school-class.show', [$schoolClass, 'secao' => 'atividades'])"
                class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
            >
                <x-lucide-x />
                Cancelar
            </x-primary-link>
            <x-primary-button
                type="submit"
                form="activity-form"
                class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
            >
                <x-lucide-check />
                Salvar
            </x-primary-button>
        </x-slot>
    </form>

    @pushOnce ('scripts')
        <script>
            (() => {
                // Choices vem do <script> global do <head>.
                // Funções ficam em window para o Alpine resolver x-data="deadlinePicker()" etc.
                // (choicesSelect e choicesBaseConfig vêm do componente class-content.select)
                const register = (name, factory) => {
                    window[name] = factory;
                };

                const pad = (n) => String(n).padStart(2, '0');
                const toIso = (d) =>
                    `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
                const fromIso = (iso) => {
                    const [y, m, d] = iso.split('-').map(Number);
                    return new Date(y, m - 1, d);
                };

                /**
                 * Data (calendário) + hora + minutos (Choices) => um único <input name="deadline">
                 * no formato Y-m-d\TH:i, o mesmo que o datetime-local enviava.
                 */
                register('deadlinePicker', ({ value = '' } = {}) => {
                    const [initialDate = '', initialTime = ''] = value ? value.split('T') : [];
                    const [initialHour = '', initialMinute = ''] = initialTime.split(':');
                    const start = initialDate ? fromIso(initialDate) : new Date();

                    return {
                        open: false,
                        date: initialDate,
                        hour: initialHour,
                        minute: initialMinute,
                        viewYear: start.getFullYear(),
                        viewMonth: start.getMonth(),
                        hourChoices: null,
                        minuteChoices: null,
                        todayIso: toIso(new Date()),
                        weekdays: ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'],

                        init() {
                            const timeOptions = {
                                ...window.choicesBaseConfig,
                                searchEnabled: false,
                            };
                            this.hourChoices = new Choices(this.$refs.hour, timeOptions);
                            this.minuteChoices = new Choices(this.$refs.minute, timeOptions);

                            this.$refs.hour.addEventListener(
                                'change',
                                (e) => (this.hour = e.target.value)
                            );
                            this.$refs.minute.addEventListener(
                                'change',
                                (e) => (this.minute = e.target.value)
                            );

                            this.syncTime();
                        },

                        destroy() {
                            this.hourChoices?.destroy();
                            this.minuteChoices?.destroy();
                        },

                        // valor final enviado ao backend
                        get value() {
                            if (!this.date) return '';
                            return `${this.date}T${this.hour || '23'}:${this.minute || '59'}`;
                        },

                        get label() {
                            if (!this.date) return '';
                            return fromIso(this.date).toLocaleDateString('pt-BR', {
                                day: '2-digit',
                                month: 'long',
                                year: 'numeric',
                            });
                        },

                        get monthLabel() {
                            const label = new Date(
                                this.viewYear,
                                this.viewMonth,
                                1
                            ).toLocaleDateString('pt-BR', {
                                month: 'long',
                                year: 'numeric',
                            });
                            return label.charAt(0).toUpperCase() + label.slice(1);
                        },

                        // 6 semanas x 7 dias, começando no domingo
                        get days() {
                            const first = new Date(this.viewYear, this.viewMonth, 1);
                            return Array.from({ length: 42 }, (_, i) => {
                                const d = new Date(
                                    this.viewYear,
                                    this.viewMonth,
                                    1 - first.getDay() + i
                                );
                                return {
                                    iso: toIso(d),
                                    day: d.getDate(),
                                    inMonth: d.getMonth() === this.viewMonth,
                                };
                            });
                        },

                        shiftMonth(delta) {
                            const d = new Date(this.viewYear, this.viewMonth + delta, 1);
                            this.viewYear = d.getFullYear();
                            this.viewMonth = d.getMonth();
                        },

                        pick(iso) {
                            this.date = iso;
                            // sem horário escolhido ainda: sugere fim do dia (e mostra nos seletores)
                            if (!this.hour) this.hour = '23';
                            if (!this.minute) this.minute = '59';
                            this.syncTime();
                            this.open = false;
                        },

                        goToday() {
                            const now = new Date();
                            this.viewYear = now.getFullYear();
                            this.viewMonth = now.getMonth();
                            this.pick(toIso(now));
                        },

                        clear() {
                            this.date = '';
                            this.hour = '';
                            this.minute = '';
                            this.syncTime();
                            this.open = false;
                        },

                        // espelha o estado do Alpine nos dois Choices e liga/desliga conforme há data
                        syncTime() {
                            this.hour
                                ? this.hourChoices.setChoiceByValue(this.hour)
                                : this.hourChoices.removeActiveItems();
                            this.minute
                                ? this.minuteChoices.setChoiceByValue(this.minute)
                                : this.minuteChoices.removeActiveItems();

                            if (this.date) {
                                this.hourChoices.enable();
                                this.minuteChoices.enable();
                            } else {
                                this.hourChoices.disable();
                                this.minuteChoices.disable();
                            }
                        },
                    };
                });

                /**
                 * Upload com lista de arquivos, remoção individual, drag & drop e validação de limite.
                 * Mantém o <input type="file"> sincronizado via DataTransfer, então o submit normal
                 * (files[]) continua funcionando sem mudança no backend.
                 */
                register(
                    'fileUploader',
                    ({ maxFiles = 5, maxFileMb = 10, existing = [], removed = [] } = {}) => ({
                        existing, // arquivos já salvos: [{ id, name, size, url }]
                        removed: removed.map(String), // ids marcados para remoção
                        files: [],
                        errors: [],
                        dragging: false,

                        isRemoved(id) {
                            return this.removed.includes(String(id));
                        },

                        toggleRemove(id) {
                            const key = String(id);
                            this.removed = this.isRemoved(key)
                                ? this.removed.filter((r) => r !== key)
                                : [...this.removed, key];
                            // liberar/ocupar vaga conforme o que sai
                            this.files = this.files.slice(0, this.remainingSlots);
                            this.sync();
                        },

                        get remainingSlots() {
                            return Math.max(
                                maxFiles - (this.existing.length - this.removed.length),
                                0
                            );
                        },

                        add(fileList) {
                            this.errors = [];
                            for (const file of fileList) {
                                const duplicate = this.files.some(
                                    (f) =>
                                        f.name === file.name &&
                                        f.size === file.size &&
                                        f.lastModified === file.lastModified
                                );
                                if (duplicate) continue;

                                if (file.size > maxFileMb * 1024 * 1024) {
                                    this.errors.push(`"${file.name}" passa de ${maxFileMb} MB.`);
                                    continue;
                                }
                                if (this.files.length >= this.remainingSlots) {
                                    this.errors.push(`Limite de ${maxFiles} arquivos atingido.`);
                                    break;
                                }
                                this.files.push(file);
                            }
                            this.sync();
                        },

                        remove(index) {
                            this.files.splice(index, 1);
                            this.errors = [];
                            this.sync();
                        },

                        onPick(event) {
                            this.add(event.target.files);
                        },

                        onDrop(event) {
                            this.dragging = false;
                            this.add(event.dataTransfer.files);
                        },

                        sync() {
                            const transfer = new DataTransfer();
                            this.files.forEach((f) => transfer.items.add(f));
                            this.$refs.input.files = transfer.files;
                        },

                        size(bytes) {
                            return bytes >= 1048576
                                ? `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`
                                : `${Math.max(1, Math.round(bytes / 1024))} KB`;
                        },
                    })
                );
            })();
        </script>
    @endPushOnce
</x-class-content.page>
