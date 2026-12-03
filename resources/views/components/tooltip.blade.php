<span
    x-data="{
        alignment: 'center',
        resizeObserver: null,
        intersectionObserver: null,

        updateAlignment() {
            const rect = this.$el.parentElement.getBoundingClientRect();
            const tooltipWidth = this.$el.offsetWidth;
            const safeMargin = 48;
            const viewportWidth = document.documentElement.clientWidth;

            const center = rect.left + rect.width / 2;

            const centeredLeft = center - tooltipWidth / 2;
            const centeredRight = center + tooltipWidth / 2;

            if (centeredRight > viewportWidth - safeMargin) {
                this.alignment = 'right';
            } else if (centeredLeft < safeMargin) {
                this.alignment = 'left';
            } else {
                this.alignment = 'center';
            }
        },

        destroy() {
            this.resizeObserver?.disconnect();
            this.intersectionObserver?.disconnect();
        },
    }"
    x-init="
        $nextTick(() => {
            updateAlignment();

            resizeObserver = new ResizeObserver(() => updateAlignment());
            resizeObserver.observe($el);
            resizeObserver.observe($el.parentElement);

            intersectionObserver = new IntersectionObserver(() => updateAlignment());
            intersectionObserver.observe($el.parentElement);
        })
    "
    @resize.window="updateAlignment()"
    {{
        $attributes->merge([
            'class' =>
                'pointer-events-none absolute -top-small z-50 -translate-y-full rounded-small border-2 border-border bg-tooltip p-small text-sm font-semibold whitespace-nowrap text-text opacity-0 shadow-md transition-opacity duration-200 group-hover/tooltip:opacity-100',
        ])
    }}
    :class="{
        'left-1/2 -translate-x-1/2': alignment === 'center',
        'right-0': alignment === 'right',
        'left-0': alignment === 'left',
    }"
>
    {{ $slot }}
</span>
