@props(['action', 'name', 'label' => 'Excluir'])

<x-class-content.icon-action
    icon="trash-2"
    tone="danger"
    :label="$label"
    data-action="{{ $action }}"
    data-name="{{ $name }}"
    x-on:click="contentDeleteAction = $el.dataset.action; contentDeleteName = $el.dataset.name; confirmContentDelete = true"
/>
