import { MapPin } from 'lucide-react';
import type { Weather, WidgetsData } from '@/types';
import CitySelect from './CitySelect';

export default function WeatherWidget({ widgets, onCityChange }: { widgets: WidgetsData; onCityChange: (slug: string) => void }) {
    const weather = widgets.weather as Weather;

    return (
        <section aria-labelledby="weather-widget" className="flex flex-col gap-4 rounded-xl bg-primary bg-gradient-to-br from-white/10 to-black/35 p-5 text-white">
            <div className="flex items-center justify-between text-xs font-bold tracking-wider">
                <h2 id="weather-widget" className="uppercase">
                    Cuaca
                </h2>
                <span className="font-medium text-white/70">BMKG</span>
            </div>
            <div className="flex items-center gap-2 rounded-full bg-white/15 px-4 py-2.5">
                <MapPin className="size-4 shrink-0" aria-hidden />
                <CitySelect id="weather-city" widgets={widgets} onChange={onCityChange} className="flex-1" />
            </div>
            <div className="flex items-center gap-4">
                <img src={weather.iconUrl} alt="" className="size-20 shrink-0" loading="lazy" />
                <p>
                    <span className="text-5xl leading-none font-extrabold">
                        {weather.temperature}
                        <span className="align-top text-2xl">°C</span>
                    </span>
                    <span className="mt-1 block text-lg font-semibold">{weather.description}</span>
                </p>
            </div>
            <p className="text-sm text-white/80">
                {weather.location} · {weather.time}
            </p>
            {weather.upcoming.length > 0 && (
                <ul className="mt-auto grid grid-cols-2 gap-2">
                    {weather.upcoming.map((slot) => (
                        <li key={slot.time} className="flex items-center gap-2 rounded-lg bg-white/10 p-2.5">
                            <img src={slot.iconUrl} alt={slot.description} className="size-9 shrink-0" loading="lazy" />
                            <span className="text-sm">
                                <span className="block text-white/75">{slot.time}</span>
                                <span className="font-bold">{slot.temperature}°</span>
                            </span>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
