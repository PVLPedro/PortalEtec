@props(['icon'])

<div class="flex items-center gap-small rounded-small border border-border bg-bg-secondary p-small">
    <x-dynamic-component :component="'lucide-' . $icon" class="text-secondary" />
    <x-secondary-text>{{ $slot }}</x-secondary-text>
</div>
