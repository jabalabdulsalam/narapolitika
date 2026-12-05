<?php

namespace App\Livewire\Dashboard\Appearance;

use App\Services\ThemeService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Tampilan')]
class Index extends Component
{
    /** @var array<string, string|bool> */
    public array $options = [];

    public function mount(ThemeService $themes): void
    {
        Gate::authorize('manage-settings');

        $this->options = $themes->options($themes->active());
    }

    public function activate(string $slug, ThemeService $themes): void
    {
        Gate::authorize('manage-settings');

        $theme = $themes->find($slug);

        if ($theme === null) {
            $this->addError('theme', 'Tema tidak ditemukan.');

            return;
        }

        $themes->activate($theme);
        $this->options = $themes->options($theme);
        $this->resetErrorBag();

        $this->dispatch('toast', message: "Tema {$theme->name} diaktifkan.", type: 'success');
    }

    public function save(ThemeService $themes): void
    {
        Gate::authorize('manage-settings');

        $theme = $themes->active();

        $validated = $this->validate(
            collect($themes->rules($theme))->mapWithKeys(fn (array $rules, string $key) => ["options.{$key}" => $rules])->all(),
            attributes: collect($theme->options)->mapWithKeys(fn ($option) => ["options.{$option->key}" => strtolower($option->label)])->all(),
        );

        $themes->saveOptions($theme, $validated['options'] ?? []);
        $this->options = $themes->options($theme);

        $this->dispatch('toast', message: 'Pengaturan tema tersimpan.', type: 'success');
    }

    public function render(ThemeService $themes): View
    {
        return view('livewire.dashboard.appearance.index', [
            'themes' => $themes->all(),
            'activeTheme' => $themes->active(),
            'fonts' => ThemeService::FONT_FAMILIES,
        ]);
    }
}
