@props(['for'])

@error($for)
    <p {{ $attributes->class('text-sm text-destructive') }}>{{ $message }}</p>
@enderror
