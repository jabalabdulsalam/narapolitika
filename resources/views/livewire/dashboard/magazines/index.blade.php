<div class="grid grid-cols-1 gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">E-Tabloid</h1>
        <p class="text-muted-foreground">Edisi bulanan dibuat otomatis sebagai draf setiap tanggal 1 pagi dari artikel terpopuler bulan sebelumnya.</p>
    </div>

    @if ($this->issues->isEmpty())
        <x-ui.empty-state icon="book-open" title="Belum ada edisi" description="Edisi pertama muncul tanggal 1 bulan depan, setelah ada artikel terbit." />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Periode</th>
                    <th>Artikel</th>
                    <th>Status</th>
                    <th class="w-28 text-right!">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->issues as $issue)
                    <tr wire:key="issue-{{ $issue->id }}">
                        <td><a href="{{ route('dashboard.magazines.edit', $issue) }}" wire:navigate class="font-medium hover:underline">{{ $issue->title }}</a></td>
                        <td class="text-muted-foreground">{{ $issue->periodLabel() }}</td>
                        <td>{{ $issue->articles_count }}</td>
                        <td><x-ui.badge :variant="$issue->published_at ? 'success' : 'secondary'">{{ $issue->published_at ? 'Terbit' : 'Draf' }}</x-ui.badge></td>
                        <td>
                            <div class="flex justify-end gap-1">
                                @if ($issue->published_at)
                                    <x-ui.button variant="ghost" size="icon" class="size-8" :href="route('magazines.show', $issue->slug)" target="_blank" aria-label="Lihat {{ $issue->title }}">
                                        <x-ui.icon name="external-link" />
                                    </x-ui.button>
                                @endif
                                <x-ui.button variant="ghost" size="icon" class="size-8" :href="route('dashboard.magazines.edit', $issue)" wire:navigate aria-label="Edit {{ $issue->title }}">
                                    <x-ui.icon name="pencil" />
                                </x-ui.button>
                                <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $issue->id }})" wire:confirm="Hapus edisi {{ $issue->title }}? Artikelnya tetap ada, hanya dikeluarkan dari edisi ini." aria-label="Hapus {{ $issue->title }}">
                                    <x-ui.icon name="trash" />
                                </x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>
    @endif
</div>
