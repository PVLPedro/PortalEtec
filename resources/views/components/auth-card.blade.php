@props (['status' => null])

<x-guest-layout>
    <x-auth-session-status :status="$status ?? session('status')" />

    <section
        class="relative flex max-h-[90dvh] w-full max-w-120 flex-col items-center gap-large overflow-auto rounded-regular border-2 border-border bg-bg-secondary p-large shadow-md"
    >
        <x-theme class="fixed top-large right-large text-text" />

        <a href="/">
            <x-application-logo class="h-32 w-full fill-current" />
        </a>

        {{ $slot }}
    </section>
</x-guest-layout>
