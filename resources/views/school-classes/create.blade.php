<x-app-layout>
    <style>
        :root {
            --color-school-class: var(--color-accent);
            --color-school-class-bg: var(--color-accent-bg);
        }
    </style>
    <div
        x-data="{
            course: '',
            courseName: '',
            grade: '',
            shift: '',
            colorCode: 'accent',
            detail(e) {
                return e.detail && typeof e.detail === 'object' ? e.detail : {};
            },
            props(e) {
                let p = this.detail(e).customProperties;
                if (typeof p === 'string') {
                    try {
                        p = JSON.parse(p);
                    } catch (err) {
                        p = {};
                    }
                }
                return p || {};
            },
            label(e) {
                const d = this.detail(e);
                return d.value ? String(d.label).trim() : '';
            },
            setCourse(e) {
                const p = this.props(e);
                this.course = this.detail(e).value ? (p.initialism ?? this.label(e)) : '';
                this.courseName = this.detail(e).value ? (p.name ?? '') : '';
            },
            setGrade(e) {
                this.grade = this.label(e);
            },
            setShift(e) {
                this.shift = this.label(e);
            },
            setColor(e) {
                this.colorCode = this.detail(e).value
                    ? (this.props(e).colorCode ?? 'accent')
                    : 'accent';
            },
            get previewName() {
                return (
                    [this.grade, this.course, this.shift].filter(Boolean).join(' ') ||
                    'Nome da turma'
                );
            },
        }"
        class="grid grid-cols-1 gap-large *:w-full"
    >
        <div class="flex items-center gap-regular">
            <x-back-link />
            <h2 class="flex-1 text-xl font-semibold">Nova Turma</h2>
        </div>
        <x-card class="grid grid-cols-[auto_1fr] gap-regular">
            <span class="col-span-full flex flex-col">
                <h3 class="text-lg font-semibold">Pré-visualização da Turma</h3>
                <p class="text-sm text-secondary">Assim aparecerá a Turma para os Membros</p>
            </span>
            <div
                class="flex size-16 items-center justify-center rounded-small p-regular transition-colors"
                x-bind:style="{
                    backgroundColor: 'var(--color-' + colorCode + '-bg)',
                    color: 'var(--color-' + colorCode + ')',
                }"
            >
                <x-dynamic-component :component="'lucide-graduation-cap'" class="size-8" />
            </div>
            <span class="flex flex-col items-start justify-center gap-small">
                <x-card-text>
                    <x-slot name="primary">
                        <span x-text="previewName"></span>
                    </x-slot>
                    <x-slot name="secondary">
                        <span x-text="courseName || 'Selecione um curso'"></span>
                    </x-slot>
                </x-card-text>
            </span>
        </x-card>
        <x-card class="">
            <form
                method="POST"
                action="{{ route('school-classes.store') }}"
                class="grid h-full grid-cols-2 gap-regular"
            >
                @csrf
                <div class="flex items-center">
                    <h3 class="text-lg font-semibold">Configurações da Turma</h3>
                </div>
                <div class="flex justify-end gap-regular self-end justify-self-end">
                    <x-primary-link
                        href="{{ url()->previous() }}"
                        class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
                    >
                        <x-lucide-x />
                        Cancelar
                    </x-primary-link>
                    <x-primary-button
                        type="submit"
                        class="border-accent-hover bg-accent text-text-white hover:bg-accent-hover"
                    >
                        <x-lucide-check />
                        Criar
                    </x-primary-button>
                </div>
                <div class="grid auto-rows-min gap-regular">
                    <h3 class="col-span-full text-base font-semibold">Opções Gerais</h3>
                    <div>
                        <x-input-label for="course_id" value="Curso" />
                        <x-class-content.select
                            id="course_id"
                            name="course_id"
                            placeholder="Selecione um curso"
                            x-on:change="setCourse($event)"
                        >
                            @foreach ($courses as $course)
                                <option
                                    value="{{ $course->id }}"
                                    data-custom-properties="{{ json_encode(['initialism' => $course->initialism, 'name' => $course->name]) }}"
                                >
                                    {{ $course->name }} ({{ $course->initialism }})
                                </option>
                            @endforeach
                        </x-class-content.select>
                        <x-input-error :messages="$errors->get('course_id')" class="" />
                    </div>

                    <div>
                        <x-input-label for="grade_id" value="Série" class="" />
                        <x-class-content.select
                            id="grade_id"
                            name="grade_id"
                            placeholder="Selecione uma série"
                            x-on:change="setGrade($event)"
                        >
                            @foreach ($grades as $grade)
                                <option value="{{ $grade->id }}">{{ $grade->name }}</option>
                            @endforeach
                        </x-class-content.select>
                        <x-input-error :messages="$errors->get('grade_id')" class="" />
                    </div>

                    <div>
                        <x-input-label for="shift_id" value="Turno" class="" />
                        <x-class-content.select
                            id="shift_id"
                            name="shift_id"
                            placeholder="Selecione um turno"
                            x-on:change="setShift($event)"
                        >
                            @foreach ($shifts as $shift)
                                <option value="{{ $shift->id }}">{{ $shift->name }}</option>
                            @endforeach
                        </x-class-content.select>
                        <x-input-error :messages="$errors->get('shift_id')" class="" />
                    </div>
                </div>
                <div class="grid auto-rows-min gap-regular">
                    <h3 class="col-span-full text-base font-semibold">Personalização</h3>
                    <div>
                        <x-input-label for="color_id" value="Cor" class="" />
                        <x-class-content.select
                            id="color_id"
                            name="color_id"
                            placeholder="Selecione uma cor"
                            x-on:change="setColor($event)"
                            swatch
                        >
                            @foreach ($colors as $color)
                                <option
                                    value="{{ $color->id }}"
                                    data-custom-properties='{"colorCode": "{{ $color->code }}"}'
                                >
                                    {{ $color->name }}
                                </option>
                            @endforeach
                        </x-class-content.select>
                        <x-input-error :messages="$errors->get('color_id')" class="" />
                    </div>

                    @if ($preselectedUsers->isNotEmpty())
                        <h3 class="col-span-full text-base font-semibold">Membros</h3>
                        <span class="">Estes Usuários serão adicionados como Membros:</span>
                        <div>
                            <span class="flex flex-wrap gap-small">
                                @foreach ($preselectedUsers as $usuario)
                                    <span
                                        class="rounded-full bg-bg-secondary px-small py-smaller font-medium text-secondary capitalize"
                                    >
                                        {{ $usuario->role->value }} {{ $usuario->name }}
                                    </span>
                                    <input
                                        type="hidden"
                                        name="usuarios[]"
                                        value="{{ $usuario->id }}"
                                    />
                                @endforeach
                            </span>
                        </div>
                    @endif
                </div>
            </form>
        </x-card>
    </div>
</x-app-layout>
