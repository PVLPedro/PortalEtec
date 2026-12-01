@props(['href' => null])

{{--
    Célula de texto: linha principal + linha secundária opcional (slot "secondary").
    Com $href a célula inteira vira link e, ao passar o mouse, a secundária ganha "Clique aqui para abrir".
--}}
@php
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->class('group/cell flex flex-col justify-center rounded-regular p-regular') }}
>
    <span @class(['font-medium', 'group-hover/cell:underline' => $href])>{{ $slot }}</span>

    @if (isset($secondary) || $href)
        <x-secondary-text>
            {{ $secondary ?? '' }}
            @if ($href)
                <x-dot class="hidden group-hover/cell:inline" />
                <span class="hidden group-hover/cell:inline">Clique aqui para abrir</span>
            @endif
        </x-secondary-text>
    @endif
</{{ $tag }}>
