<div class="mx-auto grid w-full max-w-3xl gap-6">
    <x-ui.alert title="Mode pratinjau">
        Tampilan ini hanya untuk pemeriksaan isi; tata letak publik bisa berbeda.
        @can('update', $article)
            <a href="{{ route('dashboard.articles.edit', $article) }}" wire:navigate class="font-medium text-foreground underline underline-offset-4">Kembali ke editor</a>
        @endcan
    </x-ui.alert>

    <article class="grid gap-4">
        <p class="text-sm font-medium text-primary">{{ $article->category?->name }}</p>
        <h1 class="text-3xl leading-tight font-bold tracking-tight">{{ $article->title }}</h1>
        <p class="text-sm text-muted-foreground">
            {{ $article->author?->name }} ·
            {{ ($article->published_at ?? $article->updated_at)->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB ·
            <x-ui.badge :variant="$article->status->badgeVariant()">{{ $article->status->label() }}</x-ui.badge>
        </p>

        @if ($article->featuredMedia)
            <figure class="grid gap-2">
                <img src="{{ $article->featuredMedia->variantUrl('large') }}" alt="{{ $article->featuredMedia->alt }}" class="w-full rounded-lg border">
                @if ($article->image_caption || $article->image_credit)
                    <figcaption class="text-sm text-muted-foreground">
                        {{ $article->image_caption }}
                        @if ($article->image_credit)
                            <span class="italic">({{ $article->image_credit }})</span>
                        @endif
                    </figcaption>
                @endif
            </figure>
        @endif

        @if ($article->excerpt)
            <p class="text-lg text-muted-foreground">{{ $article->excerpt }}</p>
        @endif

        {{-- Content is sanitized by ContentSanitizer before it is stored. --}}
        <div class="article-content">{!! $article->content !!}</div>

        @if ($article->tags->isNotEmpty())
            <div class="flex flex-wrap gap-2 border-t pt-4">
                @foreach ($article->tags as $tag)
                    <x-ui.badge variant="outline" wire:key="preview-tag-{{ $tag->id }}">#{{ $tag->name }}</x-ui.badge>
                @endforeach
            </div>
        @endif
    </article>
</div>
