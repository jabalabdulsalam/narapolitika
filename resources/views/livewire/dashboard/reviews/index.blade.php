<div class="grid grid-cols-1 gap-6">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Tinjauan</h1>
        <p class="text-muted-foreground">Artikel yang diajukan penulis, diurutkan dari yang paling lama menunggu.</p>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
        <div class="grid gap-6">
            <section class="grid gap-2" aria-labelledby="pending-heading">
                <h2 id="pending-heading" class="text-sm font-medium text-muted-foreground">Dalam review redaksi ({{ $this->pending->count() }})</h2>
                @forelse ($this->pending as $article)
                    <button
                        type="button"
                        wire:key="pending-{{ $article->id }}"
                        wire:click="select({{ $article->id }})"
                        @class([
                            'grid gap-1 rounded-lg border p-3 text-left text-sm outline-none transition-colors hover:bg-accent focus-visible:ring-[3px] focus-visible:ring-ring/50',
                            'border-primary bg-accent' => $article->id === $selectedId,
                        ])
                        @if ($article->id === $selectedId) aria-current="true" @endif
                    >
                        <span class="line-clamp-2 font-medium">{{ $article->title }}</span>
                        <span class="text-xs text-muted-foreground">{{ $article->author?->name }} · {{ $article->category?->name }} · {{ $article->updated_at->diffForHumans() }}</span>
                    </button>
                @empty
                    <x-ui.empty-state icon="clipboard-check" title="Tidak ada antrean" description="Semua artikel sudah ditinjau." />
                @endforelse
            </section>

            @if ($this->scheduled->isNotEmpty())
                <section class="grid gap-2" aria-labelledby="scheduled-heading">
                    <h2 id="scheduled-heading" class="text-sm font-medium text-muted-foreground">Terjadwal ({{ $this->scheduled->count() }})</h2>
                    @foreach ($this->scheduled as $article)
                        <div wire:key="scheduled-{{ $article->id }}" class="grid gap-1 rounded-lg border p-3 text-sm">
                            <a href="{{ route('dashboard.articles.preview', $article) }}" wire:navigate class="line-clamp-2 font-medium hover:underline">{{ $article->title }}</a>
                            <span class="text-xs text-muted-foreground">{{ $article->published_at->translatedFormat('d M Y, H:i') }} WIB · {{ $article->author?->name }}</span>
                        </div>
                    @endforeach
                </section>
            @endif
        </div>

        @if ($this->selected)
            @php($article = $this->selected)
            <div class="grid gap-6" wire:key="review-{{ $article->id }}">
                <x-ui.card>
                    <x-ui.card.content class="grid gap-4">
                        <div class="flex flex-wrap items-end gap-2">
                            <x-ui.button wire:click="publish" wire:confirm="Terbitkan artikel ini sekarang?">
                                <x-ui.icon name="circle-check" />
                                Terbitkan sekarang
                            </x-ui.button>
                            <form wire:submit="schedule" class="flex flex-wrap items-end gap-2">
                                <div class="grid gap-1">
                                    <x-ui.label for="scheduled-at" class="text-xs text-muted-foreground">Jadwalkan pada</x-ui.label>
                                    <x-ui.input id="scheduled-at" type="datetime-local" wire:model="scheduledAt" class="w-auto" :invalid="$errors->has('scheduledAt')" />
                                </div>
                                <x-ui.button type="submit" variant="outline">
                                    <x-ui.icon name="calendar-clock" />
                                    Jadwalkan
                                </x-ui.button>
                            </form>
                            <x-ui.button variant="destructive" class="ml-auto" x-on:click="$dispatch('open-dialog', 'reject-article')">
                                <x-ui.icon name="pencil" />
                                Minta revisi
                            </x-ui.button>
                        </div>
                        <x-ui.field-error for="scheduledAt" />
                    </x-ui.card.content>
                </x-ui.card>

                <article class="grid gap-4">
                    <p class="text-sm font-medium text-primary">{{ $article->category?->name }}</p>
                    <h2 class="text-2xl leading-tight font-bold tracking-tight">{{ $article->title }}</h2>
                    <p class="text-sm text-muted-foreground">Oleh {{ $article->author?->name }} · diajukan {{ $article->updated_at->translatedFormat('d F Y, H:i') }} WIB</p>
                    @if ($article->featuredMedia)
                        <img src="{{ $article->featuredMedia->variantUrl('large') }}" alt="{{ $article->featuredMedia->alt }}" class="w-full rounded-lg border">
                    @endif
                    @if ($article->excerpt)
                        <p class="text-lg text-muted-foreground">{{ $article->excerpt }}</p>
                    @endif
                    {{-- Content is sanitized by ContentSanitizer before it is stored. --}}
                    <div class="article-content">{!! $article->content !!}</div>
                    @if ($article->tags->isNotEmpty())
                        <div class="flex flex-wrap gap-2 border-t pt-4">
                            @foreach ($article->tags as $tag)
                                <x-ui.badge variant="outline" wire:key="review-tag-{{ $tag->id }}">#{{ $tag->name }}</x-ui.badge>
                            @endforeach
                        </div>
                    @endif
                </article>

                <x-ui.dialog name="reject-article" title="Minta revisi" description="Catatan akan ditampilkan kepada penulis di editor dan dikirim lewat email.">
                    <form wire:submit="reject" class="grid gap-4">
                        <div class="grid gap-2">
                            <x-ui.label for="reject-note">Catatan</x-ui.label>
                            <x-ui.textarea id="reject-note" wire:model="note" rows="4" :invalid="$errors->has('note')" />
                            <x-ui.field-error for="note" />
                        </div>
                        <div class="flex justify-end gap-2">
                            <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'reject-article')">Batal</x-ui.button>
                            <x-ui.button type="submit" variant="destructive">Kirim permintaan revisi</x-ui.button>
                        </div>
                    </form>
                </x-ui.dialog>
            </div>
        @endif
    </div>
</div>
