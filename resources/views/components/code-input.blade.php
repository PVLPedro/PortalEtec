{{--
    Campo de código (OTP): UM <input> real, invisível e esticado por cima de N caixas
    desenhadas. Assim o autopreenchimento do SMS/e-mail (one-time-code), colar, backspace
    e o teclado numérico funcionam nativamente; as caixas só exibem o que foi digitado.

    Uso: <x-code-input :invalid="$errors->has('code')" required autofocus />
    O valor segue indo no campo "code" (string só com dígitos), então o controller não muda.

    Sem maxlength de propósito: ao colar "123 456", o maxlength cortaria antes de
    limparmos os espaços e perderia um dígito. O limite é aplicado em sanitize().
--}}
@props (['length' => 6, 'invalid' => false])

@php
    $length = (int) $length;
    $pattern = '[0-9]{' . $length . '}';
@endphp

<div
    x-data="{
        code: '',
        length: {{ $length }},
        invalid: @js((bool) $invalid),
        focused: false,
        get active() {
            return Math.min(this.code.length, this.length - 1);
        },
        sanitize(el) {
            this.code = el.value.replace(/\D/g, '').slice(0, this.length);
            el.value = this.code;
            this.invalid = false;
        },
        toEnd(el) {
            el.setSelectionRange(el.value.length, el.value.length);
        },
    }"
    class="relative"
>
    <input
        type="text"
        inputmode="numeric"
        {{
            $attributes->merge([
                'id' => 'code',
                'name' => 'code',
                'autocomplete' => 'one-time-code',
                'pattern' => $pattern,
            ])
        }}
        x-on:input="sanitize($el)"
        x-on:focus="focused = true"
        x-on:blur="focused = false"
        x-on:click="toEnd($el)"
        x-on:keydown="
            if (['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes($event.key))
                $event.preventDefault();
        "
        :aria-invalid="invalid"
        class="absolute inset-0 z-10 h-full w-full cursor-text text-base opacity-0"
    />

    <div class="pointer-events-none flex justify-center gap-small" aria-hidden="true">
        <template x-for="i in length" :key="i">
            <div
                class="relative flex h-12 max-w-12 min-w-0 flex-1 items-center justify-center rounded-small border-2 bg-bg-input text-xl font-semibold text-text shadow-md"
                :class="invalid
                    ? 'border-red-500'
                    : focused && i - 1 === active
                      ? 'border-accent'
                      : 'border-border'"
            >
                <span x-text="code[i - 1] ?? ''"></span>
                <span
                    x-show="focused && i - 1 === active && !code[i - 1]"
                    class="absolute h-6 w-px animate-pulse bg-text"
                ></span>
            </div>
        </template>
    </div>
</div>
