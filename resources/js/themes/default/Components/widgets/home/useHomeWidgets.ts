import { useEffect, useState } from 'react';
import type { WidgetsData } from '@/types';

const CITY_KEY = 'widget_city';

/**
 * Loads the home widgets after the page renders, for the city the reader picked last time.
 */
export function useHomeWidgets(url: string) {
    const [city, setCityState] = useState<string | null>(null);
    const [data, setData] = useState<WidgetsData | null>(null);
    const [failed, setFailed] = useState(false);

    useEffect(() => setCityState(localStorage.getItem(CITY_KEY) ?? ''), []);

    useEffect(() => {
        if (city === null) {
            return;
        }

        const controller = new AbortController();

        fetch(`${url}?kota=${encodeURIComponent(city)}`, { headers: { Accept: 'application/json' }, signal: controller.signal })
            .then((response) => (response.ok ? response.json() : Promise.reject(new Error(String(response.status)))))
            .then((widgets: WidgetsData) => setData(widgets))
            .catch((error: Error) => error.name !== 'AbortError' && setFailed(true));

        return () => controller.abort();
    }, [url, city]);

    function setCity(slug: string) {
        localStorage.setItem(CITY_KEY, slug);
        setCityState(slug);
    }

    return { data, failed, setCity };
}

const rupiahFormat = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

export function rupiah(value: number, decimals = 0): string {
    return `Rp${decimals > 0 ? value.toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) : rupiahFormat.format(value)}`;
}

export function percent(value: number): string {
    return `${value > 0 ? '+' : ''}${value.toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}%`;
}

export function trendClass(value: number): string {
    if (value > 0) {
        return 'text-emerald-600 dark:text-emerald-400';
    }

    return value < 0 ? 'text-red-600 dark:text-red-400' : 'text-muted';
}
