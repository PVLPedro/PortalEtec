<header class="t-0 sticky z-10 col-span-2 flex items-center justify-between text-text">
    <figure class="relative h-18 px-regular">
        <a href="{{ Auth::user()->homeRoute() }}">
            <x-application-logo class="h-full" />
        </a>
    </figure>
    <ul class="flex items-center justify-center gap-smaller p-regular">
        <x-etec-switcher />
        <x-theme />
        <x-dropdown>
            <x-slot name="trigger">
                <button
                    type="button"
                    class="flex items-center gap-regular rounded-regular text-start"
                >
                    <x-avatar :name="Auth::user()->name" />

                    <div class="flex items-start gap-regular leading-tight">
                        <span class="font-semibold">{{ Auth::user()->name }}</span>
                        @if (Auth::user()->identifier)
                            <x-tag> #{{ Auth::user()->identifier }} </x-tag>
                        @endif
                    </div>
                </button>
            </x-slot>

            <x-slot name="header">
                {{ __('layout.header.options') }}
            </x-slot>

            <x-slot name="content">
                <x-dropdown-link :href="route('profile.edit')">
                    <x-lucide-user />
                    Perfil
                </x-dropdown-link>

                <x-dropdown-link :href="route('profile.edit')">
                    <x-lucide-settings />
                    Configurações
                </x-dropdown-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-dropdown-link
                        :href="route('logout')"
                        onclick="
                            event.preventDefault();
                            this.closest('form').submit();
                        "
                        class="text-danger"
                    >
                        <x-lucide-log-out />
                        <span>Desconectar-se</span>
                    </x-dropdown-link>
                </form>
            </x-slot>
            @push ('scripts')
            <script></script>
        </x-dropdown>
    </ul>
</header>
