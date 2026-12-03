<div
    id="toggle-theme"
    {{
        $attributes->merge([
            'class' =>
                'flex items-center justify-center rounded-regular p-regular text-text *:size-8 hover:bg-bg-primary-hover',
        ])
    }}
>
    <x-lucide-sun class="inline dark:hidden"></x-lucide-sun>
    <x-lucide-moon class="hidden dark:inline"></x-lucide-moon>
</div>

@push ('scripts')
    <script>
        $(function () {
            function getTheme() {
                return localStorage.getItem('theme') === 'dark' ? 'dark' : 'light';
            }

            function updateTheme() {
                $('body').toggleClass('dark', getTheme() === 'dark');
            }

            updateTheme();

            $('#toggle-theme').on('click', function () {
                localStorage.setItem('theme', getTheme() === 'dark' ? 'light' : 'dark');
                updateTheme();
            });
        });
    </script>
@endpush