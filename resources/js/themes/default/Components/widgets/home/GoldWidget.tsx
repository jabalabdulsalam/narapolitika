import { Coins } from 'lucide-react';
import { useState } from 'react';
import type { GoldPrice } from '@/types';
import SegmentedTabs from './SegmentedTabs';
import Sparkline from './Sparkline';
import { percent, rupiah, trendClass } from './useHomeWidgets';

function millions(value: number): string {
    return `Rp${(value / 1_000_000).toLocaleString('id-ID', { maximumFractionDigits: 1 })} jt`;
}

export default function GoldWidget({ gold }: { gold: GoldPrice }) {
    const ranges = Object.keys(gold.history).filter((range) => gold.history[range].length > 1);
    const [range, setRange] = useState(ranges[0]);
    const rising = gold.monthChange >= 0;

    return (
        <section aria-labelledby="gold-widget" className="flex flex-col gap-4 rounded-xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900/50 dark:bg-amber-950/30">
            <div className="flex items-start gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-amber-400/25 text-amber-600 dark:text-amber-400" aria-hidden>
                    <Coins className="size-5" />
                </span>
                <div className="min-w-0 flex-1">
                    <h2 id="gold-widget" className="text-lg font-bold">
                        Emas per Mayam
                    </h2>
                    <p className="text-sm text-muted">Emas 24K · 1 mayam = 3,33 gram</p>
                </div>
                <p className="shrink-0 text-right text-xs text-muted">
                    hari ini
                    <span className={`block text-sm font-semibold ${trendClass(gold.dayChangePercent)}`}>
                        {gold.dayChangePercent > 0 ? '▲ ' : gold.dayChangePercent < 0 ? '▼ ' : ''}
                        {percent(gold.dayChangePercent)}
                    </span>
                </p>
            </div>
            <div>
                <p className="text-3xl font-extrabold tabular-nums">{rupiah(gold.pricePerMayam)}</p>
                <p className={`text-sm ${trendClass(gold.monthChange)}`}>
                    <span className="font-semibold">
                        {rising ? 'Naik' : 'Turun'} {rupiah(Math.abs(gold.monthChange))}
                    </span>{' '}
                    ({percent(gold.monthChangePercent)}) dalam 1 bulan terakhir
                </p>
            </div>
            {range && <Sparkline values={gold.history[range]} area endDot className={`h-28 ${rising ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'}`} />}
            {ranges.length > 1 && <SegmentedTabs label="Rentang grafik" options={ranges} value={range} onChange={setRange} />}
            <p className="mt-auto text-xs text-muted">
                1 gram ≈ {millions(gold.pricePerGram)} · 10 mayam ≈ {millions(gold.pricePerMayam * 10)}. Estimasi harga dunia, harga toko bisa berbeda (currency-api, {gold.date}).
            </p>
        </section>
    );
}
