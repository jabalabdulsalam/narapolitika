@props(['default'])

<div x-data="{ tab: @js($default) }" {{ $attributes->class('flex flex-col gap-2') }}>{{ $slot }}</div>
