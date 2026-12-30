import { Check, ChevronDown } from 'lucide-react';
import { useEffect, useId, useRef, useState } from 'react';
import type { KeyboardEvent } from 'react';
import { createPortal } from 'react-dom';

export interface SelectOption {
    value: string;
    label: string;
}

interface Props {
    value: string;
    options: SelectOption[];
    onChange: (value: string) => void;
    label: string;
    id?: string;
    /** Classes for the trigger button; the menu always uses the theme surface. */
    className?: string;
}

/**
 * Select-only combobox (WAI-ARIA pattern): focus stays on the button, the menu is portalled so overflow-hidden parents cannot clip it.
 */
export default function Select({ value, options, onChange, label, id, className = '' }: Props) {
    const listId = useId();
    const button = useRef<HTMLButtonElement>(null);
    const list = useRef<HTMLUListElement>(null);
    const typed = useRef({ text: '', at: 0 });
    const [open, setOpen] = useState(false);
    const [active, setActive] = useState(0);
    const [rect, setRect] = useState<DOMRect | null>(null);
    const selected = Math.max(0, options.findIndex((option) => option.value === value));

    useEffect(() => {
        if (!open) {
            return;
        }

        const close = () => setOpen(false);
        const onPointer = (event: PointerEvent) => {
            if (!button.current?.contains(event.target as Node) && !list.current?.contains(event.target as Node)) {
                close();
            }
        };

        window.addEventListener('scroll', close, true);
        window.addEventListener('resize', close);
        document.addEventListener('pointerdown', onPointer);
        list.current?.querySelector(`[data-index="${active}"]`)?.scrollIntoView({ block: 'nearest' });

        return () => {
            window.removeEventListener('scroll', close, true);
            window.removeEventListener('resize', close);
            document.removeEventListener('pointerdown', onPointer);
        };
    }, [open, active]);

    function show() {
        setRect(button.current?.getBoundingClientRect() ?? null);
        setActive(selected);
        setOpen(true);
    }

    function choose(index: number) {
        setOpen(false);
        button.current?.focus();

        if (options[index] && options[index].value !== value) {
            onChange(options[index].value);
        }
    }

    function typeahead(key: string) {
        const now = Date.now();
        typed.current = { text: now - typed.current.at > 700 ? key : typed.current.text + key, at: now };
        const match = options.findIndex((option) => option.label.toLowerCase().startsWith(typed.current.text.toLowerCase()));

        if (match >= 0) {
            open ? setActive(match) : choose(match);
        }
    }

    function onKeyDown(event: KeyboardEvent<HTMLButtonElement>) {
        const { key } = event;
        const printable = key.length === 1 && !event.ctrlKey && !event.metaKey && !event.altKey;

        if (!open) {
            if (['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(key)) {
                event.preventDefault();
                show();
            } else if (printable) {
                typeahead(key);
            }

            return;
        }

        const last = options.length - 1;
        const actions: Record<string, () => void> = {
            ArrowDown: () => setActive((index) => Math.min(last, index + 1)),
            ArrowUp: () => setActive((index) => Math.max(0, index - 1)),
            Home: () => setActive(0),
            End: () => setActive(last),
            Enter: () => choose(active),
            ' ': () => choose(active),
            Escape: () => setOpen(false),
        };

        if (key === 'Tab') {
            setOpen(false);
        } else if (actions[key]) {
            event.preventDefault();
            actions[key]();
        } else if (printable) {
            typeahead(key);
        }
    }

    return (
        <>
            <button
                ref={button}
                id={id}
                type="button"
                role="combobox"
                aria-label={label}
                aria-haspopup="listbox"
                aria-expanded={open}
                aria-controls={listId}
                aria-activedescendant={open ? `${listId}-${active}` : undefined}
                onClick={() => (open ? setOpen(false) : show())}
                onKeyDown={onKeyDown}
                className={`flex cursor-pointer items-center justify-between gap-2 text-left outline-none focus-visible:ring-2 focus-visible:ring-primary/40 ${className}`}
            >
                <span className="truncate">{options[selected]?.label}</span>
                <ChevronDown className={`size-4 shrink-0 opacity-70 transition-transform ${open ? 'rotate-180' : ''}`} aria-hidden />
            </button>
            {open &&
                rect &&
                createPortal(
                    <ul
                        ref={list}
                        id={listId}
                        role="listbox"
                        aria-label={label}
                        style={{
                            ...(rect.bottom + 300 > window.innerHeight && rect.top > 300 ? { bottom: window.innerHeight - rect.top + 4 } : { top: rect.bottom + 4 }),
                            left: rect.left,
                            minWidth: Math.max(rect.width, 160),
                        }}
                        className="fixed z-[100] max-h-72 max-w-[calc(100vw-1rem)] overflow-y-auto rounded-lg border border-line bg-surface p-1 text-sm text-ink shadow-lg"
                    >
                        {options.map((option, index) => (
                            <li
                                key={option.value}
                                id={`${listId}-${index}`}
                                data-index={index}
                                role="option"
                                aria-selected={index === selected}
                                onMouseDown={(event) => event.preventDefault()}
                                onMouseMove={() => setActive(index)}
                                onClick={() => choose(index)}
                                className={`relative flex cursor-pointer items-center rounded-md py-2 pr-8 pl-3 select-none ${index === active ? 'bg-primary/10 text-primary' : ''} ${index === selected ? 'font-semibold' : ''}`}
                            >
                                <span className="truncate">{option.label}</span>
                                {index === selected && <Check className="absolute right-2 size-4 text-primary" aria-hidden />}
                            </li>
                        ))}
                    </ul>,
                    document.body,
                )}
        </>
    );
}
