interface Props {
    label: string;
    options: string[];
    value: string;
    onChange: (value: string) => void;
}

export default function SegmentedTabs({ label, options, value, onChange }: Props) {
    return (
        <div role="tablist" aria-label={label} className="flex gap-1 rounded-full bg-soft p-1">
            {options.map((option) => (
                <button
                    key={option}
                    type="button"
                    role="tab"
                    aria-selected={option === value}
                    onClick={() => onChange(option)}
                    className={`flex-auto rounded-full px-2 py-1.5 text-sm font-semibold whitespace-nowrap transition ${option === value ? 'bg-surface text-primary shadow-sm' : 'text-muted hover:text-ink'}`}
                >
                    {option}
                </button>
            ))}
        </div>
    );
}
