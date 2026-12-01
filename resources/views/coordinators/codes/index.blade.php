<x-app-layout>
    <div class="flex w-full flex-col gap-large">
        <div class="flex flex-wrap items-center justify-between gap-regular rounded-large border border-border bg-bg-secondary p-large">
            <div class="flex flex-col gap-smaller">
                <h1 class="text-xl font-semibold text-text">
                    Códigos de Autorização para Coordenadores
                </h1>
                <p class="text-sm text-secondary">
                    Gere códigos de uso único com validade de 48 horas para autorizar o cadastro de novos coordenadores.
                    Limite semanal: <strong>{{ $weeklyCount }} / {{ $weeklyLimit }}</strong> códigos gerados nos últimos 7 dias
                    ({{ $remaining }} {{ $remaining === 1 ? 'restante' : 'restantes' }}).
                </p>
            </div>

            <form method="POST" action="{{ route('coordinator-codes.store') }}">
                @csrf
                <x-accent-button :disabled="$remaining === 0">
                    <x-lucide-key-round class="size-4" />
                    Gerar Novo Código
                </x-accent-button>
            </form>
        </div>

        @if (session('status'))
            <div class="rounded-regular border border-green-500/30 bg-green-500/10 p-regular text-sm font-medium text-green-600 dark:text-green-400">
                {{ session('status') }}
            </div>
        @endif

        @error ('code_generation')
            <div class="rounded-regular border border-red-500/30 bg-red-500/10 p-regular text-sm font-medium text-red-600 dark:text-red-400">
                {{ $message }}
            </div>
        @enderror

        <div class="overflow-x-auto rounded-large border border-border bg-bg-secondary">
            @if ($codes->isEmpty())
                <div class="p-large text-center text-sm text-secondary">
                    Nenhum código de autorização foi gerado por você ainda.
                </div>
            @else
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-bg-primary text-xs font-semibold uppercase tracking-wider text-secondary">
                            <th class="px-4 py-3">Código</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Gerado em</th>
                            <th class="px-4 py-3">Expira em</th>
                            <th class="px-4 py-3">Utilizado em / por</th>
                            <th class="px-4 py-3 text-right">Ações</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($codes as $item)
                            @php
                                $used = $item->isUsed();
                                $expired = ! $used && $item->isExpired();
                            @endphp
                            <tr class="{{ $used ? 'bg-bg-primary/60 opacity-70' : ($expired ? 'opacity-65' : '') }}">
                                <td class="px-4 py-3">
                                    <span @class([
                                        'inline-block rounded-small px-2.5 py-1 font-mono text-base font-bold tracking-widest',
                                        'bg-bg-primary text-secondary line-through' => $used,
                                        'bg-bg-primary text-secondary' => $expired,
                                        'bg-accent/10 text-accent' => ! $used && ! $expired,
                                    ])>
                                        {{ $item->code }}
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    @if ($used)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-slate-500/15 px-2.5 py-0.5 text-xs font-semibold text-slate-600 dark:text-slate-300">
                                            <x-lucide-check-check class="size-3.5" />
                                            Utilizado
                                        </span>
                                    @elseif ($expired)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-red-500/15 px-2.5 py-0.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                            <x-lucide-clock-alert class="size-3.5" />
                                            Expirado
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 rounded-full bg-green-500/15 px-2.5 py-0.5 text-xs font-semibold text-green-600 dark:text-green-400">
                                            <x-lucide-shield-check class="size-3.5" />
                                            Disponível
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-secondary">
                                    {{ $item->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-3 text-secondary">
                                    {{ $item->expires_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-4 py-3 text-secondary">
                                    @if ($used)
                                        <div class="flex flex-col">
                                            <span>{{ $item->used_at->format('d/m/Y H:i') }}</span>
                                            @if ($item->usedByUser)
                                                <span class="text-xs text-secondary/80">
                                                    por {{ $item->usedByUser->name }} ({{ $item->usedByUser->email }})
                                                </span>
                                            @endif
                                        </div>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($item->isAvailable())
                                        <button
                                            type="button"
                                            x-data="{
                                                copied: false,
                                                async copy(text) {
                                                    if (navigator.clipboard && window.isSecureContext) {
                                                        await navigator.clipboard.writeText(text);
                                                    } else {
                                                        const el = document.createElement('textarea');
                                                        el.value = text;
                                                        el.setAttribute('readonly', '');
                                                        el.style.position = 'fixed';
                                                        el.style.opacity = '0';
                                                        document.body.appendChild(el);
                                                        el.select();
                                                        el.setSelectionRange(0, text.length);
                                                        document.execCommand('copy');
                                                        document.body.removeChild(el);
                                                    }
                                                    this.copied = true;
                                                    setTimeout(() => (this.copied = false), 2000);
                                                },
                                            }"
                                            x-on:click="copy('{{ $item->code }}')"
                                            class="inline-flex items-center gap-1.5 rounded-small border border-border bg-bg-primary px-3 py-1.5 text-xs font-medium text-text transition hover:bg-bg-primary-hover"
                                        >
                                            <template x-if="!copied">
                                                <span class="inline-flex items-center gap-1.5">
                                                    <x-lucide-copy class="size-3.5" />
                                                    Copiar
                                                </span>
                                            </template>
                                            <template x-if="copied">
                                                <span class="inline-flex items-center gap-1.5 text-green-600 dark:text-green-400">
                                                    <x-lucide-check class="size-3.5" />
                                                    Copiado!
                                                </span>
                                            </template>
                                        </button>
                                    @else
                                        <span class="text-xs text-secondary">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
</x-app-layout>
