@props(['items' => []])

{{-- $items: list<array{label: string, url?: string|null}> --}}
<nav aria-label="Breadcrumb" {{ $attributes }}>
    <ol class="flex flex-wrap items-center gap-1.5 text-sm break-words text-muted-foreground">
        @foreach ($items as $item)
            <li class="inline-flex items-center gap-1.5">
                @if (! $loop->last && ! empty($item['url']))
                    <a href="{{ $item['url'] }}" wire:navigate class="transition-colors hover:text-foreground">{{ $item['label'] }}</a>
                @else
                    <span @if ($loop->last) aria-current="page" class="font-normal text-foreground" @endif>{{ $item['label'] }}</span>
                @endif
            </li>
            @unless ($loop->last)
                <li role="presentation" aria-hidden="true"><x-ui.icon name="chevron-right" class="size-3.5" /></li>
            @endunless
        @endforeach
    </ol>
</nav>
