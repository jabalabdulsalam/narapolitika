{{-- Livewire-aware paginator view: {{ $items->links('components.ui.pagination') }} --}}
@php
    $pageName = $paginator->getPageName();
    $linkClass = 'inline-flex size-9 items-center justify-center rounded-md text-sm transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50 outline-none';
@endphp

@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex items-center justify-between gap-4">
        <p class="text-sm text-muted-foreground">
            Menampilkan {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }}
        </p>
        <ul class="flex items-center gap-1">
            <li>
                <button type="button" wire:click="previousPage('{{ $pageName }}')" @disabled($paginator->onFirstPage())
                    class="{{ $linkClass }} disabled:pointer-events-none disabled:opacity-50" aria-label="Sebelumnya">
                    <x-ui.icon name="chevron-left" />
                </button>
            </li>
            @foreach ($elements as $element)
                @if (is_string($element))
                    <li class="max-sm:hidden"><span class="{{ $linkClass }} pointer-events-none">…</span></li>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        <li wire:key="page-{{ $pageName }}-{{ $page }}" @class(['max-sm:hidden' => $page != $paginator->currentPage()])>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page" class="{{ $linkClass }} border bg-background shadow-xs">{{ $page }}</span>
                            @else
                                <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" class="{{ $linkClass }}">{{ $page }}</button>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
            <li>
                <button type="button" wire:click="nextPage('{{ $pageName }}')" @disabled(! $paginator->hasMorePages())
                    class="{{ $linkClass }} disabled:pointer-events-none disabled:opacity-50" aria-label="Berikutnya">
                    <x-ui.icon name="chevron-right" />
                </button>
            </li>
        </ul>
    </nav>
@endif
