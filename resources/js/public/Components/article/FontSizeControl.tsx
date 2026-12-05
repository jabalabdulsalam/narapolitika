export type FontSize = 'sm' | 'md' | 'lg';

export const fontSizeClasses: Record<FontSize, string> = {
    sm: 'text-base',
    md: 'text-lg',
    lg: 'text-xl',
};

const options: { value: FontSize; label: string; className: string }[] = [
    { value: 'sm', label: 'Teks kecil', className: 'text-xs' },
    { value: 'md', label: 'Teks sedang', className: 'text-sm' },
    { value: 'lg', label: 'Teks besar', className: 'text-lg' },
];

export default function FontSizeControl({ value, onChange }: { value: FontSize; onChange: (value: FontSize) => void }) {
    return (
        <div role="group" aria-label="Ukuran teks" className="flex items-center gap-1">
            {options.map((option) => (
                <button
                    key={option.value}
                    type="button"
                    onClick={() => onChange(option.value)}
                    aria-pressed={value === option.value}
                    aria-label={option.label}
                    className={`inline-flex size-8 items-center justify-center rounded-md font-bold ${option.className} ${value === option.value ? 'bg-ink text-white' : 'bg-white text-ink hover:text-primary'}`}
                >
                    A
                </button>
            ))}
        </div>
    );
}
