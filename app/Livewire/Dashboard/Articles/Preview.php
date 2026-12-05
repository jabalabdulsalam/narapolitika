<?php

namespace App\Livewire\Dashboard\Articles;

use App\Models\Article;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Pratinjau artikel')]
class Preview extends Component
{
    #[Locked]
    public Article $article;

    public function mount(Article $article): void
    {
        $this->authorize('view', $article);

        $this->article = $article->load(['author:id,name', 'category:id,name', 'tags:id,name', 'featuredMedia']);
    }

    public function render(): View
    {
        return view('livewire.dashboard.articles.preview');
    }
}
