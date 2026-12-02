@props ([
    'placeholder' => null,
    'search' => true,
    'disabledWhen' => null,
])

{{--
    Select com Choices (busca + placeholder). Uso:

    <x-class-content.select id="side_id" name="side_id" placeholder="Todos os alunos">
        <option value="1" @selected (...)>Lado A</option>
    </x-class-content.select>

    $placeholder:  texto da opção vazia (value=""). Ela continua selecionável, então serve para "limpar".
    $search:       liga/desliga a barra de pesquisa.
    $disabledWhen: expressão Alpine do escopo pai (ex.: "isCourse") que habilita/desabilita o select.
    Atributos extras (id, name, x-on:change...) vão para o <select>.
    Não use x-model aqui: o Choices dispara um CustomEvent no "change" e o x-model leria o detail.
    Use x-on:change="valor = $event.target.value".
    Não use "required": o select original fica oculto e o navegador não consegue focá-lo.
--}}
<div
    x-data="choicesSelect(@js(['searchEnabled' => (bool) $search, 'disabledWhen' => $disabledWhen]))"
    class="w-full"
>
    <select x-ref="select" {{ $attributes }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif

        {{ $slot }}
    </select>
</div>

@pushOnce ('scripts')
    <script>
        (() => {
            // Choices vem do <script> global do <head>.
            window.choicesBaseConfig = {
                allowHTML: false,
                shouldSort: false,
                placeholder: true,
                itemSelectText: '',
                searchPlaceholderValue: 'Pesquisar...',
                noResultsText: 'Nenhum resultado encontrado',
                noChoicesText: 'Nenhuma opção disponível',
            };

            window.choicesSelect = ({
                searchEnabled = true,
                disabledWhen = null,
                ...options
            } = {}) => ({
                choices: null,

                init() {
                    this.choices = new Choices(this.$refs.select, {
                        ...window.choicesBaseConfig,
                        searchEnabled,
                        ...options,
                    });

                    if (disabledWhen) {
                        const apply = (off) =>
                            off ? this.choices.disable() : this.choices.enable();
                        apply(this.$data[disabledWhen]);
                        this.$watch(disabledWhen, apply);
                    }
                },

                destroy() {
                    this.choices?.destroy();
                },
            });
        })();
    </script>
@endPushOnce
