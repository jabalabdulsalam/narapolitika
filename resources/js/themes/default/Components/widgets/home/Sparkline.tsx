import { useId } from 'react';

interface Props {
    values: number[];
    className?: string;
    area?: boolean;
    endDot?: boolean;
}

/**
 * Line chart without axes, stretched to its box. The stroke color comes from the text color.
 */
export default function Sparkline({ values, className = '', area = false, endDot = false }: Props) {
    const gradientId = useId();

    if (values.length < 2) {
        return null;
    }

    const min = Math.min(...values);
    const range = Math.max(...values) - min || 1;
    const points = values.map((value, index) => [(index / (values.length - 1)) * 100, 28 - ((value - min) / range) * 26] as const);
    const line = points.map(([x, y]) => `${x.toFixed(2)},${y.toFixed(2)}`).join(' ');
    const [lastX, lastY] = points[points.length - 1];

    return (
        <div className={`relative ${className}`} aria-hidden>
            <svg viewBox="0 0 100 30" preserveAspectRatio="none" className="size-full overflow-visible">
                {area && (
                    <>
                        <defs>
                            <linearGradient id={gradientId} x1="0" x2="0" y1="0" y2="1">
                                <stop offset="0%" stopColor="currentColor" stopOpacity="0.25" />
                                <stop offset="100%" stopColor="currentColor" stopOpacity="0" />
                            </linearGradient>
                        </defs>
                        <polygon points={`0,30 ${line} 100,30`} fill={`url(#${gradientId})`} />
                    </>
                )}
                <polyline points={line} fill="none" stroke="currentColor" strokeWidth="1.75" strokeLinejoin="round" vectorEffect="non-scaling-stroke" />
            </svg>
            {endDot && <span className="absolute size-3 -translate-1/2 rounded-full border-2 border-surface bg-current" style={{ left: `${lastX}%`, top: `${(lastY / 30) * 100}%` }} />}
        </div>
    );
}
