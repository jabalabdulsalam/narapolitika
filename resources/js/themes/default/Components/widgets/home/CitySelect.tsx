import { ChevronDown } from 'lucide-react';
import type { WidgetsData } from '@/types';

interface Props {
    id: string;
    widgets: WidgetsData;
    onChange: (slug: string) => void;
    className?: string;
}

/**
 * Native select styled to blend into the red widget panels.
 */
export default function CitySelect({ id, widgets, onChange, className = '' }: Props) {
    return (
        <div className={`relative ${className}`}>
            <label htmlFor={id} className="sr-only">
                Pilih kota
            </label>
            <select
                id={id}
                value={widgets.city}
                onChange={(event) => onChange(event.target.value)}
                className="w-full cursor-pointer appearance-none bg-transparent pr-7 font-semibold text-white outline-none [&>option]:text-ink"
            >
                {widgets.cities.map((city) => (
                    <option key={city.slug} value={city.slug}>
                        {city.name}
                    </option>
                ))}
            </select>
            <ChevronDown className="pointer-events-none absolute top-1/2 right-1 size-4 -translate-y-1/2 text-white/80" aria-hidden />
        </div>
    );
}
