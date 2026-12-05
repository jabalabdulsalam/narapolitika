@props(['icon' => 'inbox', 'title', 'description' => null])

<div {{ $attributes->class('flex flex-col items-center justify-center gap-3 rounded-lg border border-dashed p-10 text-center') }}>
    <div class="flex size-12 items-center justify-center rounded-full bg-muted">
        <x-ui.icon :name="$icon" class="size-6 text-muted-foreground" />
    </div>
    <div class="space-y-1">
        <h3 class="font-semibold">{{ $title }}</h3>
        @if ($description)
            <p class="text-sm text-muted-foreground">{{ $description }}</p>
        @endif
    </div>
    @if (! $slot->isEmpty())
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>
