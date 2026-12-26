import { TrendingUp } from 'lucide-react';
import { useState } from 'react';
import type { WidgetsData } from '@/types';
import SegmentedTabs from './SegmentedTabs';
import Sparkline from './Sparkline';
import { percent, rupiah, trendClass } from './useHomeWidgets';

const NAMES: Record<string, string> = {
    USD: 'Dolar AS',
    EUR: 'Euro',
    GBP: 'Pound Inggris',
    AUD: 'Dolar Australia',
    SGD: 'Dolar Singapura',
    MYR: 'Ringgit Malaysia',
    JPY: 'Yen Jepang',
    CNY: 'Yuan Tiongkok',
    SAR: 'Riyal Saudi',
    AED: 'Dirham UEA',
    QAR: 'Riyal Qatar',
    KWD: 'Dinar Kuwait',
};

export default function CurrencyWidget({ widgets }: { widgets: WidgetsData }) {
    const groups = Object.keys(widgets.currencies).filter((group) => widgets.currencies[group].length > 0);
    const [group, setGroup] = useState(groups[0]);

    return (
        <section aria-labelledby="currency-widget" className="flex flex-col gap-4 rounded-xl border border-line bg-surface p-5">
            <div className="flex items-center gap-3">
                <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary" aria-hidden>
                    <TrendingUp className="size-5" />
                </span>
                <div>
                    <h2 id="currency-widget" className="text-lg font-bold">
                        Kurs Rupiah
                    </h2>
                    <p className="text-sm text-muted">Kurs pasar · {widgets.currencyDate}</p>
                </div>
            </div>
            <SegmentedTabs label="Kelompok mata uang" options={groups} value={group} onChange={setGroup} />
            <ul className="divide-y divide-line">
                {widgets.currencies[group].map((currency) => {
                    const rising = currency.history[currency.history.length - 1] >= currency.history[0];

                    return (
                        <li key={currency.code} className="grid grid-cols-[minmax(0,1fr)_64px_auto] items-center gap-3 py-2.5">
                            <span className="min-w-0">
                                <span className="block font-bold">{currency.code}</span>
                                <span className="block truncate text-xs text-muted">{NAMES[currency.code] ?? currency.code}</span>
                            </span>
                            <Sparkline values={currency.history} className={`h-7 ${rising ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'}`} />
                            <span className="text-right">
                                <span className="block font-bold tabular-nums">{rupiah(currency.rate, currency.rate < 1000 ? 2 : 0)}</span>
                                <span className={`block text-xs font-semibold tabular-nums ${trendClass(currency.changePercent)}`}>
                                    {currency.changePercent > 0 ? '▲ ' : currency.changePercent < 0 ? '▼ ' : ''}
                                    {percent(currency.changePercent)}
                                </span>
                            </span>
                        </li>
                    );
                })}
            </ul>
            <p className="mt-auto text-xs text-muted">Grafik 30 hari terakhir. Sumber: currency-api.</p>
        </section>
    );
}
