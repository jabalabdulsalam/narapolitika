<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Iklan</h1>
            <p class="text-muted-foreground">Slot iklan di header dan sidebar situs.</p>
        </div>
        <x-ui.button wire:click="create">
            <x-ui.icon name="plus" />
            Tambah iklan
        </x-ui.button>
    </div>

    @if ($this->ads->isEmpty())
        <x-ui.empty-state icon="megaphone" title="Belum ada iklan" />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th>Nama</th>
                    <th>Posisi</th>
                    <th>Jenis</th>
                    <th>Masa tayang</th>
                    <th>Status</th>
                    <th class="w-24"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->ads as $ad)
                    <tr wire:key="ad-{{ $ad->id }}">
                        <td class="font-medium">{{ $ad->name }}</td>
                        <td>{{ $ad->position->label() }}</td>
                        <td class="text-muted-foreground">{{ $ad->html_code ? 'Kode HTML' : 'Gambar' }}</td>
                        <td class="whitespace-nowrap text-muted-foreground">
                            {{ $ad->starts_at?->translatedFormat('d M Y') ?? 'Sekarang' }} – {{ $ad->ends_at?->translatedFormat('d M Y') ?? 'seterusnya' }}
                        </td>
                        <td><x-ui.badge :variant="match ($ad->displayStatus()) { 'Aktif' => 'success', 'Terjadwal' => 'outline', default => 'secondary' }">{{ $ad->displayStatus() }}</x-ui.badge></td>
                        <td>
                            <div class="flex justify-end gap-1">
                                <x-ui.button variant="ghost" size="icon" class="size-8" wire:click="edit({{ $ad->id }})" aria-label="Edit {{ $ad->name }}">
                                    <x-ui.icon name="pencil" />
                                </x-ui.button>
                                <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $ad->id }})" wire:confirm="Hapus iklan {{ $ad->name }}?" aria-label="Hapus {{ $ad->name }}">
                                    <x-ui.icon name="trash" />
                                </x-ui.button>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>
    @endif

    <x-ui.dialog name="ad-form" :title="$editingId ? 'Edit iklan' : 'Tambah iklan'" class="max-w-xl">
        <form wire:submit="save" class="grid gap-4">
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <x-ui.label for="ad-name">Nama</x-ui.label>
                    <x-ui.input id="ad-name" wire:model="name" :invalid="$errors->has('name')" />
                    <x-ui.field-error for="name" />
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="ad-position">Posisi</x-ui.label>
                    <x-ui.select id="ad-position" wire:model="position">
                        @foreach ($positions as $positionOption)
                            <option value="{{ $positionOption->value }}">{{ $positionOption->label() }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.field-error for="position" />
                </div>
            </div>
            <div class="grid gap-2">
                <x-ui.label>Gambar</x-ui.label>
                <div class="flex items-center gap-3">
                    @if ($this->selectedMedia)
                        <img src="{{ $this->selectedMedia->variantUrl('large') }}" alt="" class="h-14 max-w-48 rounded-md border object-contain">
                    @endif
                    <x-ui.button variant="outline" size="sm" x-on:click="$dispatch('close-dialog', 'ad-form'); $dispatch('open-media-picker', { target: 'ad' })">
                        <x-ui.icon name="image" />
                        {{ $this->selectedMedia ? 'Ganti' : 'Pilih gambar' }}
                    </x-ui.button>
                    @if ($this->selectedMedia)
                        <x-ui.button variant="ghost" size="sm" wire:click="$set('mediaId', null)">Hapus</x-ui.button>
                    @endif
                </div>
                <x-ui.field-error for="mediaId" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="ad-target">Tautan tujuan</x-ui.label>
                <x-ui.input id="ad-target" wire:model="targetUrl" placeholder="https://…" :invalid="$errors->has('targetUrl')" />
                <x-ui.field-error for="targetUrl" />
            </div>
            <div class="grid gap-2">
                <x-ui.label for="ad-html">Kode HTML (opsional, menggantikan gambar)</x-ui.label>
                <x-ui.textarea id="ad-html" wire:model="htmlCode" rows="4" class="font-mono text-xs" :invalid="$errors->has('htmlCode')" />
                <p class="text-sm text-muted-foreground">Kode dijalankan apa adanya di situs. Hanya tempel kode dari jaringan iklan tepercaya.</p>
                <x-ui.field-error for="htmlCode" />
            </div>
            <div class="grid grid-cols-2 gap-4">
                <div class="grid gap-2">
                    <x-ui.label for="ad-starts">Mulai tayang</x-ui.label>
                    <x-ui.input id="ad-starts" type="datetime-local" wire:model="startsAt" :invalid="$errors->has('startsAt')" />
                    <x-ui.field-error for="startsAt" />
                </div>
                <div class="grid gap-2">
                    <x-ui.label for="ad-ends">Selesai tayang</x-ui.label>
                    <x-ui.input id="ad-ends" type="datetime-local" wire:model="endsAt" :invalid="$errors->has('endsAt')" />
                    <x-ui.field-error for="endsAt" />
                </div>
            </div>
            <x-ui.label>
                <x-ui.switch wire:model="isActive" />
                Aktif
            </x-ui.label>
            <div class="flex justify-end gap-2">
                <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'ad-form')">Batal</x-ui.button>
                <x-ui.button type="submit">Simpan</x-ui.button>
            </div>
        </form>
    </x-ui.dialog>

    <livewire:dashboard.media.picker />
</div>
