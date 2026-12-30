import Select from '../../ui/Select';
import type { WidgetsData } from '@/types';

interface Props {
    id: string;
    widgets: WidgetsData;
    onChange: (slug: string) => void;
    className?: string;
}

/**
 * City picker styled to blend into the red widget panels.
 */
export default function CitySelect({ id, widgets, onChange, className = '' }: Props) {
    return (
        <div className={className}>
            <Select
                id={id}
                label="Pilih kota"
                value={widgets.city}
                options={widgets.cities.map((city) => ({ value: city.slug, label: city.name }))}
                onChange={onChange}
                className="w-full rounded-md font-semibold text-white focus-visible:ring-white/60"
            />
        </div>
    );
}
