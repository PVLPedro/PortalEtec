@php
    $classSections = [
        'disciplinas' => ['label' => 'Disciplinas', 'icon' => 'book-marked'],
        'atividades' => ['label' => 'Atividades', 'icon' => 'notebook'],
        'comunicados' => ['label' => 'Comunicados', 'icon' => 'message-square-text'],
        'membros' => ['label' => 'Membros', 'icon' => 'users'],
    ];
    $isStudent = auth()->user()->isStudent();
    $onClassPage = request()->routeIs('school-class.show');
    $currentSection = $onClassPage
        ? (array_key_exists(request('secao'), $classSections)
            ? request('secao')
            : 'disciplinas')
        : null;

    // Fora da página da turma, o aluno usa a turma dele
    $schoolClass = request()->route('schoolClass') ?? ($isStudent ? auth()->user()->schoolClass : null);
    $showSections = $schoolClass && ($onClassPage || $isStudent);
@endphp

<aside
    id="sidebar"
    x-data="{ current: @js($currentSection), onClassPage: @js($onClassPage) }"
    x-on:section-changed.window="current = $event.detail"
    class="group/sidebar sticky flex h-full w-60 flex-col gap-larger self-start overflow-auto rounded-large border border-border bg-bg-secondary p-regular text-nowrap text-text transition-[width] duration-300"
>
    <button
        id="toggle-sidebar"
        class="flex w-full items-center justify-end gap-regular overflow-hidden rounded-regular border border-border bg-bg-primary p-regular text-start hover:bg-bg-primary-hover"
    >
        <span class="grow text-lg/tight">{{ __('layout.sidebar.menu') }}</span>
        <x-lucide-menu class="shrink-0"></x-lucide-menu>
    </button>

    <div class="flex w-full flex-col items-start gap-smaller">
        @if (auth()->user()->isStudent())
            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                <x-slot name="icon">
                    <x-lucide-layout-dashboard class="mr-0.5 shrink-0" />
                </x-slot>
                <span class="grow"> {{ __('layout.sidebar.overview') }} </span>
            </x-nav-link>
        @endif

        @if (auth()->user()->isStudent())
            <x-nav-link
                :href="route('school-class.mine')"
                :active="request()->routeIs('school-class.*')"
            >
                <x-slot name="icon">
                    <x-lucide-graduation-cap class="mr-0.5 shrink-0" />
                </x-slot>
                <span class="grow"> Turma </span>
            </x-nav-link>
        @else
            <x-nav-link
                :href="route('school-classes.index')"
                :active="request()->routeIs('school-classes.*', 'school-class.*')"
            >
                <x-slot name="icon">
                    <x-lucide-graduation-cap class="mr-0.5 shrink-0" />
                </x-slot>
                <span class="grow"> Turmas </span>
            </x-nav-link>
        @endif

        @if ($showSections)
            <div
                class="ml-4 flex w-[calc(100%-1.75rem)] flex-col gap-smaller border-l-2 border-border pl-2 group-data-[collapsed=true]/sidebar:ml-0 group-data-[collapsed=true]/sidebar:w-full group-data-[collapsed=true]/sidebar:border-l-0 group-data-[collapsed=true]/sidebar:pl-0"
            >
                @foreach ($classSections as $slug => $item)
                    <x-nav-link
                        :href="route('school-class.show', [$schoolClass, 'secao' => $slug])"
                        class="pl-smaller! group-data-[collapsed=true]/sidebar:pl-regular!"
                        x-bind:class="current === '{{ $slug }}' ? 'text-accent' : ''"
                        x-on:click="if (onClassPage) { $event.preventDefault(); $dispatch('set-section', '{{ $slug }}') }"
                    >
                        <x-slot name="icon">
                            <x-dynamic-component
                                :component="'lucide-' . $item['icon']"
                                class="mr-0.5 shrink-0"
                            />
                        </x-slot>
                        <span class="grow"> {{ $item['label'] }} </span>
                    </x-nav-link>
                @endforeach
            </div>
        @endif

        @if (auth()->user()->role === \App\Enums\Role::Coordenador)
            <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                <x-slot name="icon">
                    <x-lucide-user-round-group class="mr-0.5 shrink-0" />
                </x-slot>
                <span class="grow"> {{ __('layout.sidebar.users') }} </span>
            </x-nav-link>

            <x-nav-link
                :href="route('students.bulk.create')"
                :active="request()->routeIs('students.bulk.*')"
            >
                <x-slot name="icon">
                    <x-lucide-user-plus class="shrink-0"></x-lucide-user-plus>
                </x-slot>
                <span class="grow"> Alunos </span>
            </x-nav-link>

            <x-nav-link
                :href="route('coordinator-codes.index')"
                :active="request()->routeIs('coordinator-codes.*')"
            >
                <x-slot name="icon">
                    <x-lucide-key-round class="shrink-0" />
                </x-slot>
                <span class="grow"> Códigos </span>
            </x-nav-link>
        @endif
    </div>
</aside>

@push ('scripts')
    <script>
        $(function () {
            const $sidebar = $('#sidebar');

            function getMode() {
                return localStorage.getItem('sidebar') === 'hidden' ? 'hidden' : 'show';
            }

            function updateSidebar() {
                if ($sidebar.length === 0) return;

                const collapsed = getMode() === 'hidden';

                $sidebar
                    .toggleClass('w-60', !collapsed)
                    .toggleClass('w-18.5', collapsed)
                    .attr('data-collapsed', collapsed ? 'true' : 'false');
            }

            function toggleSidebar() {
                localStorage.setItem('sidebar', getMode() === 'show' ? 'hidden' : 'show');
                updateSidebar();
            }

            updateSidebar();

            $('#toggle-sidebar').on('click', toggleSidebar);

            $(document).on('keydown', function (event) {
                if ($(event.target).is('input, textarea, select, [contenteditable]')) return;

                if (event.shiftKey && event.key.toLowerCase() === 's') {
                    toggleSidebar();
                }
            });
        });
    </script>
@endpush
