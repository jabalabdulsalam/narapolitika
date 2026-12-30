<div class="grid grid-cols-1 gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Pesan</h1>
        <p class="text-muted-foreground">Pesan dari formulir kontak situs.</p>
    </div>

    @if ($this->messages->isEmpty())
        <x-ui.empty-state icon="mail" title="Belum ada pesan" />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th>Pengirim</th>
                    <th>Subjek</th>
                    <th>Diterima</th>
                    <th class="w-12"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->messages as $message)
                    <tr wire:key="message-{{ $message->id }}" @class(['font-semibold' => ! $message->read_at])>
                        <td>
                            <button type="button" wire:click="open({{ $message->id }})" class="text-left hover:underline">
                                {{ $message->name }}
                                @unless ($message->read_at)
                                    <x-ui.badge class="ml-1">Baru</x-ui.badge>
                                @endunless
                            </button>
                            <p class="text-xs font-normal text-muted-foreground">{{ $message->email }}</p>
                        </td>
                        <td class="max-w-md"><span class="line-clamp-1">{{ $message->subject }}</span></td>
                        <td class="whitespace-nowrap font-normal text-muted-foreground">{{ $message->created_at->translatedFormat('d M Y, H:i') }}</td>
                        <td>
                            <x-ui.button variant="ghost" size="icon" class="size-8 text-destructive" wire:click="delete({{ $message->id }})" wire:confirm="Hapus pesan ini?" aria-label="Hapus pesan dari {{ $message->name }}">
                                <x-ui.icon name="trash" />
                            </x-ui.button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>

        {{ $this->messages->links('components.ui.pagination') }}
    @endif

    <x-ui.dialog name="message-detail" :title="$this->openMessage?->subject" class="max-w-xl">
        @if ($this->openMessage)
            <div class="grid gap-4 text-sm">
                <p class="text-muted-foreground">
                    {{ $this->openMessage->name }} &lt;<a href="mailto:{{ $this->openMessage->email }}" class="underline">{{ $this->openMessage->email }}</a>&gt;
                    · {{ $this->openMessage->created_at->translatedFormat('d F Y, H:i') }} WIB
                </p>
                <p class="whitespace-pre-line">{{ $this->openMessage->message }}</p>
                <div class="flex justify-end gap-2">
                    <x-ui.button variant="destructive" wire:click="delete({{ $this->openMessage->id }})" wire:confirm="Hapus pesan ini?">Hapus</x-ui.button>
                    <x-ui.button :href="'mailto:'.$this->openMessage->email.'?subject='.rawurlencode('Re: '.$this->openMessage->subject)">Balas lewat email</x-ui.button>
                </div>
            </div>
        @endif
    </x-ui.dialog>
</div>
