@props(['edit', 'destroy', 'name', 'label', 'can' => true])

{{-- Editar + excluir de uma linha. $can=false não renderiza nada. --}}
@if ($can)
    <x-class-content.icon-action :href="$edit" icon="square-pen" label="Editar" />
    <x-class-content.delete-button :action="$destroy" :name="$name" :label="$label" />
@endif
