<input type="checkbox" role="switch" {{ $attributes->class([
    'relative inline-flex h-5 w-9 shrink-0 cursor-pointer appearance-none rounded-full bg-input shadow-xs transition-colors outline-none',
    'before:absolute before:top-0.5 before:left-0.5 before:size-4 before:rounded-full before:bg-background before:shadow-sm before:transition-transform',
    'checked:bg-primary checked:before:translate-x-4 dark:before:bg-foreground dark:checked:before:bg-primary-foreground',
    'focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50',
]) }}>
