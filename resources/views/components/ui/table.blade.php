<div class="relative w-full overflow-x-auto rounded-lg border">
    <table {{ $attributes->class([
        'w-full caption-bottom text-sm',
        '[&_thead_tr]:border-b [&_th]:h-10 [&_th]:px-3 [&_th]:text-left [&_th]:align-middle [&_th]:font-medium [&_th]:whitespace-nowrap [&_th]:text-muted-foreground',
        '[&_tbody_tr]:border-b [&_tbody_tr:last-child]:border-0 [&_tbody_tr]:transition-colors [&_tbody_tr:hover]:bg-muted/50',
        '[&_td]:p-3 [&_td]:align-middle',
    ]) }}>{{ $slot }}</table>
</div>
