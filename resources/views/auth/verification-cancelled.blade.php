<x-auth-card>
    <p class="text-center font-medium {{ $generalTextClass ?? '' }}">Verificação cancelada</p>

    <p class="text-center text-sm text-secondary">{{ $message }}</p>

    <div class="flex w-full flex-col gap-regular *:flex-1">
        <x-form-link href="/">
            <x-lucide-house />
            Ir para o início
        </x-form-link>
    </div>
</x-auth-card>
