@props(['variant' => 'default', 'title' => null])

@php
    $icon = ['default' => 'info', 'destructive' => 'circle-alert', 'success' => 'circle-check'][$variant];
    $classes = [
        'default' => 'bg-card text-card-foreground',
        'destructive' => 'bg-card text-destructive [&_[data-description]]:text-destructive/90',
        'success' => 'bg-card text-success [&_[data-description]]:text-success/90',
    ][$variant];
@endphp

<div role="alert" {{ $attributes->class('relative grid w-full grid-cols-[1rem_1fr] items-start gap-x-3 gap-y-0.5 rounded-lg border px-4 py-3 text-sm '.$classes) }}>
    <x-ui.icon :name="$icon" class="mt-0.5" />
    <div class="col-start-2 grid gap-1">
        @if ($title)
            <div class="font-medium tracking-tight">{{ $title }}</div>
        @endif
        <div data-description class="text-muted-foreground">{{ $slot }}</div>
    </div>
</div>
