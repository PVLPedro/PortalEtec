@props (['user' => null, 'fallback' => 'Autor removido'])

{{-- Nome + #identificador (quando existir). Aceita User ou o objeto simples de teachers(). --}}
@if ($user)
    {{ $user->name }}
    @if (!empty($user->identifier))
        <x-tag class="py-0 text-sm">#{{ $user->identifier }}</x-tag>
    @endif
@else
    {{ $fallback }}
@endif
