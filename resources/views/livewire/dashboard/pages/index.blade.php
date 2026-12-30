<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Halaman</h1>
            <p class="text-muted-foreground">Halaman statis seperti Tentang Kami, Redaksi, dan Kontak.</p>
        </div>
        <x-ui.button :href="route('dashboard.pages.create')" wire:navigate>
            <x-ui.icon name="plus" />
            Tambah halaman
        </x-ui.button>
    </div>

    @if ($this->pages->isEmpty())
        <x-ui.empty-state icon="file-text" title="Belum ada halaman" />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th>Judul</th>
                    <th>Alamat</th>
                    <th>Template</th>
                    <th>Status</th>
                    <th class="w-24"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->pages as $page)
                    <tr wire:key="page-{{ $page->id }}">
                        <td><a href="{{ route('dashboard.pages.edit', $page) }}" wire:navigate class="font-medium hover:underline">{{ $page->title }}</a></td>
                        <td class="text-muted-foreground">/{{ $page->slug }}</td>
                        <td>{{ $page->template->label() }}</td>
                        <td><x-ui.badge :variant="$page->is_published ? 'success' : 'secondary'">{{ $page->is_published ? 'Terbit' : 'Draf' }}</x-ui.badge></td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <x-ui.button variant="ghost" size="icon" class="size-8" :href="route('dashboard.pages.edit', $page)" wire:navigate aria-label="Edit {{ $page->title }}">
                                    <x-ui.icon name="pencil" />
                                </x-ui.button>
                                <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $page->id }})" wire:confirm="Hapus halaman {{ $page->title }}? Menu yang menautkannya ikut terhapus." aria-label="Hapus {{ $page->title }}">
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
