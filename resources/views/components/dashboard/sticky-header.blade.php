{{-- Page title and primary actions that stay visible while a long form scrolls. --}}
<div x-data x-init="new ResizeObserver(() => document.documentElement.style.setProperty('--sticky-header-height', $el.offsetHeight + 'px')).observe($el)" {{ $attributes->class('z-30 -mx-4 -mt-4 flex flex-wrap items-center justify-between gap-4 border-b bg-background/95 px-4 py-4 backdrop-blur md:sticky md:top-14 md:-mx-6 md:-mt-6 md:px-6') }}>
    {{ $slot }}
</div>
