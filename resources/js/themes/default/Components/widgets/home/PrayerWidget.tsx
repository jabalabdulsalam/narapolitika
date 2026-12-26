import { MoonStar } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { PrayerSchedule, WidgetsData } from '@/types';
import CitySelect from './CitySelect';

const DAY = 24 * 60;

function toMinutes(time: string): number {
    const [hours, minutes] = time.split(':').map(Number);

    return hours * 60 + minutes;
}

function jakartaMinutes(): number {
    const parts = new Intl.DateTimeFormat('en-GB', { timeZone: 'Asia/Jakarta', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).formatToParts(new Date());
    const value = (type: string) => Number(parts.find((part) => part.type === type)?.value ?? 0);

    return value('hour') * 60 + value('minute');
}

/**
 * The next prayer, minutes left, and how far along the wait since the previous prayer is; wraps past Isya to tomorrow's Subuh.
 */
function upcoming(schedule: PrayerSchedule, now: number) {
    const prayers = Object.entries(schedule.times).map(([name, time]) => ({ name, time, minutes: toMinutes(time) }));
    const nextIndex = prayers.findIndex((prayer) => prayer.minutes > now);
    const next = prayers[nextIndex === -1 ? 0 : nextIndex];
    const previous = prayers[nextIndex === -1 ? prayers.length - 1 : (nextIndex - 1 + prayers.length) % prayers.length];
    const nextAt = next.minutes > now ? next.minutes : next.minutes + DAY;
    const previousAt = previous.minutes <= now ? previous.minutes : previous.minutes - DAY;

    return { prayers, next, nextIndex: nextIndex === -1 ? 0 : nextIndex, left: nextAt - now, progress: (now - previousAt) / (nextAt - previousAt) };
}

function remaining(minutes: number): string {
    const hours = Math.floor(minutes / 60);

    return hours > 0 ? `${hours} jam ${minutes % 60} menit lagi` : `${minutes} menit lagi`;
}

export default function PrayerWidget({ widgets, onCityChange }: { widgets: WidgetsData; onCityChange: (slug: string) => void }) {
    const schedule = widgets.prayer as PrayerSchedule;
    const [now, setNow] = useState(jakartaMinutes);

    useEffect(() => {
        const timer = window.setInterval(() => setNow(jakartaMinutes()), 30_000);

        return () => window.clearInterval(timer);
    }, []);

    const { prayers, next, nextIndex, left, progress } = upcoming(schedule, now);

    return (
        <section aria-labelledby="prayer-widget" className="grid overflow-hidden rounded-xl border border-line bg-surface md:grid-cols-[minmax(0,1fr)_minmax(0,1.9fr)]">
            <div className="relative grid gap-4 bg-primary bg-gradient-to-br from-white/10 to-black/30 p-5 text-white">
                <MoonStar className="pointer-events-none absolute -right-4 -bottom-6 size-36 text-white/10" aria-hidden />
                <div className="flex items-center gap-3">
                    <span className="flex size-11 shrink-0 items-center justify-center rounded-full bg-white/15" aria-hidden>
                        <MoonStar className="size-5" />
                    </span>
                    <div className="min-w-0">
                        <h2 id="prayer-widget" className="text-sm font-semibold text-white/85">
                            Jadwal Shalat
                        </h2>
                        <CitySelect id="prayer-city" widgets={widgets} onChange={onCityChange} className="text-lg" />
                    </div>
                </div>
                <div className="flex flex-wrap items-end justify-between gap-3">
                    <p>
                        <span className="block text-sm text-white/80">Menuju {next.name}</span>
                        <span className="text-4xl leading-none font-extrabold tabular-nums">{next.time}</span>
                    </p>
                    <p className="flex items-center gap-2 rounded-full bg-white/15 px-3 py-1.5 text-sm font-semibold">
                        <span className="size-2 rounded-full bg-amber-400" aria-hidden />
                        {remaining(left)}
                    </p>
                </div>
                <div className="h-1.5 overflow-hidden rounded-full bg-white/20" role="progressbar" aria-label={`Menuju ${next.name}`} aria-valuenow={Math.round(progress * 100)} aria-valuemin={0} aria-valuemax={100}>
                    <div className="h-full rounded-full bg-amber-400" style={{ width: `${progress * 100}%` }} />
                </div>
            </div>
            <div className="grid content-center gap-4 p-5">
                <p className="text-sm">
                    <span className="font-semibold">{schedule.dateLabel}</span>
                    <span className="text-muted"> · {schedule.hijriLabel}</span>
                </p>
                <ol className="grid grid-cols-5 gap-1">
                    {prayers.map((prayer, index) => {
                        const isNext = index === nextIndex;
                        const isPast = !isNext && prayer.minutes <= now;

                        return (
                            <li key={prayer.name} className={`relative grid justify-items-center gap-1 rounded-xl px-1 py-3 text-center ${isNext ? 'bg-primary/10 ring-1 ring-primary/30' : ''}`}>
                                {index > 0 && <span className={`absolute top-[21px] right-1/2 -z-0 h-0.5 w-full ${isPast || isNext ? 'bg-primary' : 'bg-line'}`} aria-hidden />}
                                <span className={`relative size-4 rounded-full border-2 ${isNext ? 'border-amber-400 bg-amber-400' : isPast ? 'border-primary bg-primary' : 'border-line bg-surface'}`} aria-hidden />
                                <span className={`text-xs sm:text-sm ${isNext ? 'font-semibold text-primary dark:text-red-400' : 'text-muted'}`}>{prayer.name}</span>
                                <span className={`text-sm font-bold tabular-nums sm:text-lg ${isNext ? 'text-primary dark:text-red-400' : ''}`}>{prayer.time}</span>
                            </li>
                        );
                    })}
                </ol>
            </div>
        </section>
    );
}
