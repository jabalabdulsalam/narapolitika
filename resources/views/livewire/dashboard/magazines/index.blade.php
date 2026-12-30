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
                    <th class="w-16"><span class="sr-only">Aksi</span></th>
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
                            <div class="flex justify-end">
                                <x-ui.button variant="ghost" size="icon" class="size-8" :href="route('dashboard.magazines.edit', $issue)" wire:navigate aria-label="Edit {{ $issue->title }}">
                                    <x-ui.icon name="pencil" />
                                </x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>
    @endif
</div>
