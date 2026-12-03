@props ([
    'placeholder' => null,
    'search' => true,
    'disabledWhen' => null,
    'swatch' => false,
])

{{--
    Select com Choices (busca + placeholder). Uso:

    <x-class-content.select id="side_id" name="side_id" placeholder="Todos os alunos">
        <option value="1" @selected (...)>Lado A</option>
    </x-class-content.select>

    $placeholder:  texto da opção vazia (value=""). Ela continua selecionável, então serve para "limpar".
    $search:       liga/desliga a barra de pesquisa.
    $disabledWhen: expressão Alpine do escopo pai (ex.: "isCourse") que habilita/desabilita o select.
    $swatch:       mostra um quadradinho de cor ao lado de cada opção. Cada <option> precisa de
                   data-custom-properties='{"colorCode": "accent"}' (nome da cor do tema, sem "--color-").
    Para reagir à escolha, o evento "change" do Choices traz event.detail.{value,label,customProperties}.
    Atributos extras (id, name, x-on:change...) vão para o <select>.
    Não use x-model aqui: o Choices dispara um CustomEvent no "change" e o x-model leria o detail.
    Use x-on:change="valor = $event.target.value".
    Não use "required": o select original fica oculto e o navegador não consegue focá-lo.
--}}
<div
    x-data="choicesSelect(@js(['searchEnabled' => (bool) $search, 'disabledWhen' => $disabledWhen, 'swatch' => (bool) $swatch]))"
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

            // Templates de "choice" (lista) e "item" (selecionado) com um quadradinho de cor antes do label.
            window.choicesSwatchTemplates = (template, itemSelectText) => {
                const swatch = (data) => {
                    const code = data.customProperties?.colorCode ?? null;
                    const bg = code ? `var(--color-${code})` : '#ccc';
                    return `<span class="choices__color-swatch" style="background-color: ${bg}"></span>`;
                };

                return {
                    choice: ({ classNames }, data) =>
                        template(`
                            <div class="${classNames.item} ${classNames.itemChoice} ${data.disabled ? classNames.itemDisabled : classNames.itemSelectable}"
                                 data-select-text="${itemSelectText}"
                                 data-choice
                                 ${data.disabled ? 'data-choice-disabled aria-disabled="true"' : 'data-choice-selectable'}
                                 data-id="${data.id}"
                                 data-value="${data.value}"
                                 role="option">
                                ${swatch(data)}${data.label}
                            </div>
                        `),
                    item: ({ classNames }, data) =>
                        template(`
                            <div class="${classNames.item} ${data.highlighted ? classNames.highlightedState : classNames.itemSelectable} ${data.placeholder ? classNames.placeholder : ''}"
                                 data-item
                                 data-id="${data.id}"
                                 data-value="${data.value}"
                                 ${data.active ? 'aria-selected="true"' : ''}
                                 ${data.disabled ? 'aria-disabled="true"' : ''}>
                                ${swatch(data)}${data.label}
                            </div>
                        `),
                };
            };

            window.choicesSelect = ({
                searchEnabled = true,
                disabledWhen = null,
                swatch = false,
                ...options
            } = {}) => ({
                choices: null,

                init() {
                    const swatchConfig = swatch
                        ? {
                              allowHTML: true,
                              callbackOnCreateTemplates: function (template) {
                                  // "this" é a instância do Choices
                                  return window.choicesSwatchTemplates(
                                      template,
                                      this.config.itemSelectText
                                  );
                              },
                          }
                        : {};

                    this.choices = new Choices(this.$refs.select, {
                        ...window.choicesBaseConfig,
                        searchEnabled,
                        ...swatchConfig,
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
