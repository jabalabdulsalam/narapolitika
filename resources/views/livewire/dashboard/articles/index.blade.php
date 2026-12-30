@use('App\Enums\ArticleStatus')
@use('App\Models\Article')

<div class="grid grid-cols-1 gap-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">Artikel</h1>
            <p class="text-muted-foreground">{{ auth()->user()->isEditorialStaff() ? 'Semua artikel di situs.' : 'Artikel yang Anda tulis.' }}</p>
        </div>
        <x-ui.button :href="route('dashboard.articles.create')" wire:navigate>
            <x-ui.icon name="plus" />
            Tulis artikel
        </x-ui.button>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <div class="relative min-w-56 flex-1">
            <x-ui.icon name="search" class="absolute top-1/2 left-3 -translate-y-1/2 text-muted-foreground" />
            <x-ui.input type="search" wire:model.live.debounce.400ms="search" placeholder="Cari judul…" class="pl-9" aria-label="Cari judul artikel" />
        </div>
        <x-ui.select wire:model.live="status" class="w-auto" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach ($statuses as $statusOption)
                <option value="{{ $statusOption->value }}">{{ $statusOption->label() }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select wire:model.live="categoryId" class="w-auto" aria-label="Filter kategori">
            <option value="">Semua kategori</option>
            @foreach ($this->categories as $category)
                <option value="{{ $category->id }}">{{ $category->name }}</option>
            @endforeach
        </x-ui.select>
        @if (auth()->user()->isEditorialStaff())
            <x-ui.select wire:model.live="authorId" class="w-auto" aria-label="Filter penulis">
                <option value="">Semua penulis</option>
                @foreach ($this->authors as $author)
                    <option value="{{ $author->id }}">{{ $author->name }}</option>
                @endforeach
            </x-ui.select>
        @endif
    </div>

    @if (count($selected) > 0)
        <div class="flex items-center justify-between gap-4 rounded-lg border bg-muted/50 px-4 py-2 text-sm">
            <span>{{ count($selected) }} artikel dipilih</span>
            <div class="flex gap-2">
                <x-ui.button variant="ghost" size="sm" wire:click="$set('selected', [])">Batal</x-ui.button>
                <x-ui.button variant="destructive" size="sm" x-on:click="$dispatch('open-dialog', 'delete-selected')">
                    <x-ui.icon name="trash" />
                    Hapus
                </x-ui.button>
            </div>
        </div>
    @endif

    @if ($this->articles->isEmpty())
        <x-ui.empty-state icon="newspaper" title="Belum ada artikel" description="Artikel yang cocok dengan filter akan tampil di sini." />
    @else
        <x-ui.table>
            <thead>
                <tr>
                    <th class="w-10"><span class="sr-only">Pilih</span></th>
                    <th>Judul</th>
                    <th>Kategori</th>
                    @if (auth()->user()->isEditorialStaff())
                        <th>Penulis</th>
                    @endif
                    <th>Status</th>
                    <th>Diperbarui</th>
                    <th class="w-10"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($this->articles as $article)
                    <tr wire:key="article-{{ $article->id }}">
                        <td><x-ui.checkbox wire:model.live="selected" value="{{ $article->id }}" aria-label="Pilih {{ $article->title }}" /></td>
                        <td class="max-w-md">
                            @can('update', $article)
                                <a href="{{ route('dashboard.articles.edit', $article) }}" wire:navigate class="line-clamp-2 font-medium hover:underline">{{ $article->title }}</a>
                            @else
                                <span class="line-clamp-2 font-medium">{{ $article->title }}</span>
                            @endcan
                        </td>
                        <td class="text-muted-foreground">{{ $article->category?->name }}</td>
                        @if (auth()->user()->isEditorialStaff())
                            <td class="text-muted-foreground">{{ $article->author?->name }}</td>
                        @endif
                        <td><x-ui.badge :variant="$article->status->badgeVariant()">{{ $article->status->label() }}</x-ui.badge></td>
                        <td class="whitespace-nowrap text-muted-foreground">{{ $article->updated_at->translatedFormat('d M Y, H:i') }}</td>
                        <td>
                            <x-ui.dropdown>
                                <x-slot:trigger>
                                    <x-ui.button variant="ghost" size="icon" aria-label="Aksi untuk {{ $article->title }}">
                                        <x-ui.icon name="ellipsis" />
                                    </x-ui.button>
                                </x-slot:trigger>
                                <x-ui.dropdown.item :href="route('dashboard.articles.preview', $article)" wire:navigate>
                                    <x-ui.icon name="eye" /> Pratinjau
                                </x-ui.dropdown.item>
                                @can('update', $article)
                                    <x-ui.dropdown.item :href="route('dashboard.articles.edit', $article)" wire:navigate>
                                        <x-ui.icon name="pencil" /> Edit
                                    </x-ui.dropdown.item>
                                @endcan
                                @if (in_array($article->status, [ArticleStatus::Draft, ArticleStatus::Rejected], true))
                                    @can('submit', $article)
                                        <x-ui.dropdown.item wire:click="submit({{ $article->id }})">
                                            <x-ui.icon name="send" /> Ajukan untuk ditinjau
                                        </x-ui.dropdown.item>
                                    @endcan
                                @endif
                                @can('review', Article::class)
                                    @if ($article->status === ArticleStatus::Pending)
                                        <x-ui.dropdown.item :href="route('dashboard.reviews.index', ['article' => $article->id])" wire:navigate>
                                            <x-ui.icon name="clipboard-check" /> Tinjau
                                        </x-ui.dropdown.item>
                                    @elseif ($article->status === ArticleStatus::Published)
                                        <x-ui.dropdown.item wire:click="unpublish({{ $article->id }})" wire:confirm="Tarik artikel ini dari situs dan kembalikan ke draf?">
                                            <x-ui.icon name="undo" /> Tarik ke draf
                                        </x-ui.dropdown.item>
                                        <x-ui.dropdown.item wire:click="archive({{ $article->id }})" wire:confirm="Arsipkan artikel ini? Artikel tidak lagi tampil di situs.">
                                            <x-ui.icon name="archive" /> Arsipkan
                                        </x-ui.dropdown.item>
                                    @endif
                                @endcan
                                @can('delete', $article)
                                    <x-ui.dropdown.separator />
                                    <x-ui.dropdown.item variant="destructive" wire:click="delete({{ $article->id }})" wire:confirm="Hapus artikel ini?">
                                        <x-ui.icon name="trash" /> Hapus
                                    </x-ui.dropdown.item>
                                @endcan
                            </x-ui.dropdown>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>

        {{ $this->articles->links('components.ui.pagination') }}
    @endif

    <x-ui.dialog name="delete-selected" title="Hapus artikel terpilih?" description="Artikel yang sedang ditinjau atau sudah terbit milik Anda tidak akan ikut dihapus.">
        <div class="flex justify-end gap-2">
            <x-ui.button variant="outline" x-on:click="$dispatch('close-dialog', 'delete-selected')">Batal</x-ui.button>
            <x-ui.button variant="destructive" wire:click="deleteSelected">Hapus</x-ui.button>
        </div>
    </x-ui.dialog>
</div>
