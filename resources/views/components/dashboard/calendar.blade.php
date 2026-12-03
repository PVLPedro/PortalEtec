@props (['events' => []])

{{--
    Mesmo calendário do formulário de atividades (deadlinePicker), em versão compacta e só de leitura.
    Dia com entrega = borda accent. Clicar num desses dias filtra a lista abaixo; clicar de novo limpa.
    $events: [{ id, title, discipline, date (Y-m-d), day, time, url }]
--}}
<div
    x-data="dashboardCalendar({ events: @js($events) })"
    class="flex flex-col gap-small rounded-regular border-2 border-border bg-bg-secondary p-regular shadow-md"
>
    <div class="flex items-center gap-regular">
        <div
            class="flex size-12 shrink-0 items-center justify-center rounded-small bg-(--color-school-class-bg) text-(--color-school-class)"
        >
            <x-lucide-calendar class="size-6" />
        </div>
        <span class="text-lg/tight font-medium">Agenda de Atividades</span>
    </div>

    <div class="flex items-center justify-between">
        <x-primary-button
            type="button"
            x-on:click="shiftMonth(-1)"
            aria-label="Mês anterior"
            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
        >
            <x-lucide-chevron-left />
        </x-primary-button>
        <x-secondary-text class="font-semibold text-text" x-text="monthLabel" />
        <x-primary-button
            type="button"
            x-on:click="shiftMonth(1)"
            aria-label="Próximo mês"
            class="border-border bg-bg-primary text-text hover:bg-bg-primary-hover"
        >
            <x-lucide-chevron-right />
        </x-primary-button>
    </div>

    <div class="grid grid-cols-7 gap-0.5 text-center">
        <template x-for="(w, i) in weekdays" x-bind:key="i">
            <x-secondary-text class="text-sm font-semibold" x-text="w"></x-secondary-text>
        </template>
    </div>

    <div class="grid grid-cols-7 gap-0.5">
        <template x-for="d in days" x-bind:key="d.iso">
            <button
                type="button"
                x-on:click="toggle(d)"
                x-text="d.day"
                x-bind:title="
                    d.count ? d.count + (d.count === 1 ? ' atividade' : ' atividades') : null
                "
                x-bind:aria-pressed="selected === d.iso"
                class="text-md aspect-square rounded-small border-2 transition-colors"
                x-bind:class="{
                    'border-transparent': d.count === 0 && selected !== d.iso,
                    'border-accent font-semibold hover:bg-accent-bg':
                        d.count > 0 && selected !== d.iso,
                    'border-accent bg-accent font-semibold text-text-white': selected === d.iso,
                    'bg-bg-primary-hover font-semibold': d.iso === todayIso && selected !== d.iso,
                    'hover:bg-bg-primary-hover': d.count === 0 && d.iso !== todayIso,
                    'cursor-default': d.count === 0,
                    'text-secondary opacity-50': !d.inMonth && selected !== d.iso,
                }"
            ></button>
        </template>
    </div>

    <div class="mt-smaller flex flex-col gap-smaller border-t-2 border-border pt-small">
        <div
            class="flex w-full items-center gap-regular rounded-small border-2 border-border bg-bg-tertiary p-regular text-sm font-semibold text-text"
            x-text="listTitle"
        ></div>

        <div
            class="text-tertiary flex w-full items-center gap-regular rounded-small border-2 border-border bg-bg-tertiary p-regular text-sm font-semibold"
            x-show="visibleEvents.length === 0"
        >
            Nenhuma atividade com entrega neste período.
        </div>

        <template x-for="e in visibleEvents" x-bind:key="e.id">
            <a
                x-bind:href="e.url"
                {{-- class="flex items-center gap-small rounded-small border border-border bg-bg-primary p-small hover:bg-bg-secondary-hover" --}}
            >
                <x-class-content.chip class="hover:bg-bg-secondary-hover">
                    <x-slot name="day">
                        <span
                            class="w-12 shrink-0 text-center text-base font-semibold text-accent"
                            x-text="'Dia ' + e.day"
                        ></span>
                    </x-slot>
                    <span class="flex min-w-0 flex-col">
                        <span
                            class="truncate text-sm font-semibold text-text"
                            x-text="e.title"
                        ></span>
                        <span
                            class="truncate text-xs text-secondary"
                            x-text="e.discipline + ' • ' + e.time"
                        ></span>
                    </span>
                </x-class-content.chip>
            </a>
        </template>
    </div>
</div>

@pushOnce ('scripts')
    <script>
        (() => {
            const pad = (n) => String(n).padStart(2, '0');
            const toIso = (d) => `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
            const capitalize = (s) => s.charAt(0).toUpperCase() + s.slice(1);

            // Funções ficam em window para o Alpine resolver x-data="dashboardCalendar()"
            // (mesmo padrão do deadlinePicker em class-content/activities/form).
            window.dashboardCalendar = ({ events = [] } = {}) => {
                const today = new Date();

                return {
                    events,
                    viewYear: today.getFullYear(),
                    viewMonth: today.getMonth(),
                    selected: null,
                    todayIso: toIso(today),
                    weekdays: ['D', 'S', 'T', 'Q', 'Q', 'S', 'S'],

                    get eventsByDate() {
                        return this.events.reduce((map, e) => {
                            (map[e.date] ??= []).push(e);
                            return map;
                        }, {});
                    },

                    get monthLabel() {
                        return capitalize(
                            new Date(this.viewYear, this.viewMonth, 1).toLocaleDateString('pt-BR', {
                                month: 'long',
                                year: 'numeric',
                            })
                        );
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
                            const iso = toIso(d);
                            return {
                                iso,
                                day: d.getDate(),
                                inMonth: d.getMonth() === this.viewMonth,
                                count: (this.eventsByDate[iso] ?? []).length,
                            };
                        });
                    },

                    get monthEvents() {
                        const prefix = `${this.viewYear}-${pad(this.viewMonth + 1)}-`;
                        return this.events.filter((e) => e.date.startsWith(prefix));
                    },

                    get visibleEvents() {
                        return this.selected
                            ? (this.eventsByDate[this.selected] ?? [])
                            : this.monthEvents;
                    },

                    get listTitle() {
                        if (this.selected) {
                            const [y, m, d] = this.selected.split('-');
                            return `Entregas em ${d}/${m}/${y}`;
                        }
                        return `Entregas em ${this.monthLabel}`;
                    },

                    shiftMonth(delta) {
                        const d = new Date(this.viewYear, this.viewMonth + delta, 1);
                        this.viewYear = d.getFullYear();
                        this.viewMonth = d.getMonth();
                        this.selected = null;
                    },

                    // só dias com atividade são selecionáveis
                    toggle(day) {
                        if (day.count === 0) return;
                        this.selected = this.selected === day.iso ? null : day.iso;
                    },
                };
            };
        })();
    </script>
@endPushOnce
