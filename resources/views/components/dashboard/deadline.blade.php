@props(['deadline'])

{{-- "12/05/2026 às 23h59 • em 2 dias" (ou "há 2 dias" quando já passou). Menos de 24h para o prazo fica em vermelho. --}}
@php
    $past = $deadline->isPast();
    $minutes = (int) floor(abs(now()->diffInMinutes($deadline, false)));

    [$amount, $unit] = match (true) {
        $minutes < 60 => [max($minutes, 1), ['minuto', 'minutos']],
        $minutes < 1440 => [intdiv($minutes, 60), ['hora', 'horas']],
        default => [intdiv($minutes, 1440), ['dia', 'dias']],
    };

    $phrase = ($past ? 'há ' : 'em ') . $amount . ' ' . ($amount === 1 ? $unit[0] : $unit[1]);
    $urgent = ! $past && $minutes < 1440;
@endphp

{{ $deadline->format('d/m/Y') }} às {{ $deadline->format('H\hi') }}
<x-dot />
<span @class(['text-danger' => $urgent])>{{ $phrase }}</span>
