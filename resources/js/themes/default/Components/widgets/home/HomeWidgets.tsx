import CurrencyWidget from './CurrencyWidget';
import GoldWidget from './GoldWidget';
import PrayerWidget from './PrayerWidget';
import { useHomeWidgets } from './useHomeWidgets';
import WeatherWidget from './WeatherWidget';

function Skeleton() {
    return (
        <div className="grid gap-6" aria-hidden>
            <div className="h-44 animate-pulse rounded-xl bg-line" />
            <div className="grid gap-6 md:grid-cols-3">
                {[0, 1, 2].map((index) => (
                    <div key={index} className="h-96 animate-pulse rounded-xl bg-line" />
                ))}
            </div>
        </div>
    );
}

/**
 * Prayer times, weather, exchange rates, and gold; each widget hides itself when its source is unavailable.
 */
export default function HomeWidgets({ url }: { url: string }) {
    const { data, failed, setCity } = useHomeWidgets(url);

    if (failed) {
        return null;
    }

    if (!data) {
        return <Skeleton />;
    }

    const hasCurrencies = Object.values(data.currencies).some((rates) => rates.length > 0);

    return (
        <div className="grid gap-6">
            {data.prayer && <PrayerWidget widgets={data} onCityChange={setCity} />}
            <div className="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                {data.weather && <WeatherWidget widgets={data} onCityChange={setCity} />}
                {hasCurrencies && <CurrencyWidget widgets={data} />}
                {data.gold && <GoldWidget gold={data.gold} />}
            </div>
        </div>
    );
}
