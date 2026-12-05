@props(['value'])

<div role="tabpanel" x-show="tab === @js($value)" x-cloak {{ $attributes->class('outline-none') }}>{{ $slot }}</div>
