@props(['label', 'icon'])

<div class="flex flex-col gap-smaller">
    <x-secondary-text>{{ $label }}</x-secondary-text>
    <x-class-content.chip :icon="$icon">{{ $slot }}</x-class-content.chip>
</div>
