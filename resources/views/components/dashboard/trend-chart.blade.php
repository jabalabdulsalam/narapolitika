{{-- series: list of ['label' => string, 'values' => list<int>, 'color' => 'chart-1'|'chart-2'] sharing one y-axis --}}
@props(['dates', 'series'])

@php
    $count = count($dates);
    $peak = max(1, ...array_map(fn (array $item) => max($item['values'] ?: [0]), $series));
    $rawStep = max(1, $peak / 4);
    $magnitude = 10 ** floor(log10($rawStep));
    $niceMax = 4 * collect([1, 2, 5, 10])->map(fn (int $step) => $step * $magnitude)->first(fn ($step) => $step >= $rawStep);
    $ticks = collect(range(0, 4))->map(fn (int $index) => $niceMax / 4 * $index);
    $x = fn (int $index): float => $count > 1 ? $index / ($count - 1) * 100 : 50;
    $y = fn (int $value): float => 100 - $value / $niceMax * 100;
    $labels = array_map(fn (string $date) => Carbon\Carbon::parse($date)->locale('id')->translatedFormat('j M'), $dates);
    $labelEvery = max(1, (int) ceil($count / 6));
@endphp

<div
    x-data="{
        i: null,
        count: {{ $count }},
        labels: @js(array_map(fn (string $date) => Carbon\Carbon::parse($date)->locale('id')->translatedFormat('l, j F Y'), $dates)),
        series: @js(array_map(fn (array $item) => ['label' => $item['label'], 'values' => $item['values'], 'color' => $item['color']], $series)),
        max: {{ $niceMax }},
        format: new Intl.NumberFormat('id-ID'),
        pick(event) {
            const box = event.currentTarget.getBoundingClientRect();
            this.i = Math.min(this.count - 1, Math.max(0, Math.round((event.clientX - box.left) / box.width * (this.count - 1))));
        },
        x(index) { return this.count > 1 ? index / (this.count - 1) * 100 : 50 },
    }"
    {{ $attributes->class('grid gap-3') }}
>
    @if (count($series) > 1)
        <div class="flex flex-wrap gap-4 text-sm text-muted-foreground">
            @foreach ($series as $item)
                <span class="inline-flex items-center gap-2"><span class="size-2.5 rounded-full bg-{{ $item['color'] }}"></span>{{ $item['label'] }}</span>
            @endforeach
        </div>
    @endif

    <div class="flex gap-2">
        <div class="relative h-60 w-10 shrink-0 text-right font-mono text-xs tabular-nums text-muted-foreground" aria-hidden="true">
            @foreach ($ticks as $tick)
                <span class="absolute right-0 translate-y-1/2" style="bottom: {{ $tick / $niceMax * 100 }}%">{{ Number::abbreviate($tick, maxPrecision: 1) }}</span>
            @endforeach
        </div>

        <div class="relative h-60 flex-1 touch-none" x-on:pointermove="pick($event)" x-on:pointerleave="i = null" role="img" aria-label="Grafik tren harian {{ collect($series)->pluck('label')->implode(' dan ') }}">
            @foreach ($ticks as $tick)
                <div class="absolute inset-x-0 border-t {{ $loop->first ? 'border-border' : 'border-dashed border-border/70' }}" style="bottom: {{ $tick / $niceMax * 100 }}%"></div>
            @endforeach

            <svg viewBox="0 0 100 100" preserveAspectRatio="none" class="absolute inset-0 size-full overflow-visible" aria-hidden="true">
                @foreach ($series as $item)
                    @php($points = collect($item['values'])->map(fn (int $value, int $index) => round($x($index), 3).','.round($y($value), 3))->implode(' '))
                    @if ($loop->first)
                        <polygon points="0,100 {{ $points }} 100,100" fill="var(--{{ $item['color'] }})" fill-opacity="0.08" />
                    @endif
                    <polyline points="{{ $points }}" fill="none" stroke="var(--{{ $item['color'] }})" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" />
                @endforeach
            </svg>

            <template x-if="i !== null">
                <div>
                    <div class="pointer-events-none absolute inset-y-0 w-px bg-foreground/30" x-bind:style="`left: ${x(i)}%`"></div>
                    <template x-for="item in series" x-bind:key="item.label">
                        <div class="pointer-events-none absolute size-2.5 -translate-x-1/2 translate-y-1/2 rounded-full ring-2 ring-card" x-bind:class="`bg-${item.color}`" x-bind:style="`left: ${x(i)}%; bottom: ${item.values[i] / max * 100}%`"></div>
                    </template>
                    <div
                        class="pointer-events-none absolute top-0 z-10 min-w-44 rounded-lg border bg-popover px-3 py-2 text-xs text-popover-foreground shadow-md"
                        x-bind:style="`left: ${x(i)}%; transform: translateX(${x(i) > 60 ? 'calc(-100% - 12px)' : '12px'})`"
                    >
                        <p class="mb-1 font-medium whitespace-nowrap" x-text="labels[i]"></p>
                        <template x-for="item in series" x-bind:key="item.label">
                            <p class="flex items-center justify-between gap-4">
                                <span class="inline-flex items-center gap-1.5 text-muted-foreground"><span class="size-2 rounded-full" x-bind:class="`bg-${item.color}`"></span><span x-text="item.label"></span></span>
                                <span class="font-medium tabular-nums" x-text="format.format(item.values[i])"></span>
                            </p>
                        </template>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <div class="relative ml-12 h-4 font-mono text-xs text-muted-foreground" aria-hidden="true">
        @foreach ($labels as $index => $label)
            @if ($index % $labelEvery === 0 || $index === $count - 1)
                @continue($index !== $count - 1 && $count - 1 - $index < $labelEvery / 2)
                <span class="absolute whitespace-nowrap {{ $index === 0 ? '' : ($index === $count - 1 ? '-translate-x-full' : '-translate-x-1/2') }}" style="left: {{ $x($index) }}%">{{ $label }}</span>
            @endif
        @endforeach
    </div>

    <details class="text-sm">
        <summary class="cursor-pointer text-muted-foreground hover:text-foreground">Tampilkan data tabel</summary>
        <div class="mt-2 max-h-64 overflow-y-auto rounded-md border">
            <table class="w-full text-left text-xs">
                <thead class="sticky top-0 bg-muted">
                    <tr>
                        <th class="px-3 py-2 font-medium">Tanggal</th>
                        @foreach ($series as $item)
                            <th class="px-3 py-2 text-right font-medium">{{ $item['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($labels as $index => $label)
                        <tr class="border-t">
                            <td class="px-3 py-1.5">{{ $label }}</td>
                            @foreach ($series as $item)
                                <td class="px-3 py-1.5 text-right tabular-nums">{{ Number::format($item['values'][$index], locale: 'id') }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
</div>
