<?php

namespace App\Livewire\Dashboard\Settings;

use App\DTOs\SettingsData;
use App\Models\Media;
use App\Services\SettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('Pengaturan')]
class Index extends Component
{
    public const CONTACT_FIELDS = [
        'address' => 'Alamat redaksi',
        'editorial_email' => 'Email redaksi',
        'editorial_phone' => 'Telepon redaksi',
        'marketing_email' => 'Email marketing',
        'marketing_phone' => 'Telepon marketing',
    ];

    public const SOCIAL_FIELDS = [
        'facebook' => 'Facebook',
        'x' => 'X',
        'instagram' => 'Instagram',
        'youtube' => 'YouTube',
        'tiktok' => 'TikTok',
        'google_news' => 'Google News',
        'whatsapp_channel' => 'Saluran WhatsApp',
    ];

    public const PUBLISHER_FIELDS = [
        'company_name' => 'Nama perusahaan',
        'legal_info' => 'Legalitas',
        'address' => 'Alamat perusahaan',
    ];

    public const FOOTER_TITLE_FIELDS = [
        'footer_info' => 'Kolom menu 1',
        'footer_service' => 'Kolom menu 2',
        'footer_network' => 'Kolom menu 3',
    ];

    public string $siteName = '';

    public string $siteTagline = '';

    public ?int $logoMediaId = null;

    public ?int $faviconMediaId = null;

    /** @var array<string, string> */
    public array $contact = [];

    /** @var array<string, string> */
    public array $socials = [];

    /** @var array<string, string> */
    public array $publisher = [];

    /** @var array<string, string> */
    public array $footerTitles = [];

    public function mount(SettingService $settings): void
    {
        Gate::authorize('manage-settings');

        $this->siteName = (string) $settings->get('site_name', config('app.name'));
        $this->siteTagline = (string) $settings->get('site_tagline');
        $this->logoMediaId = $settings->get('logo_media_id');
        $this->faviconMediaId = $settings->get('favicon_media_id');
        $this->contact = $this->valuesFor(self::CONTACT_FIELDS, $settings->get('contact', []));
        $this->socials = $this->valuesFor(self::SOCIAL_FIELDS, $settings->get('socials', []));
        $this->publisher = $this->valuesFor(self::PUBLISHER_FIELDS, $settings->get('publisher', []));
        $this->footerTitles = $this->valuesFor(self::FOOTER_TITLE_FIELDS, $settings->get('footer_titles', []));
    }

    #[On('media-selected')]
    public function selectMedia(int $id, string $target, string $url = '', string $alt = ''): void
    {
        if (! in_array($target, ['logo', 'favicon'], true)) {
            return;
        }

        $this->authorize('view', Media::findOrFail($id));
        $target === 'logo' ? $this->logoMediaId = $id : $this->faviconMediaId = $id;
    }

    public function save(SettingService $settings): void
    {
        Gate::authorize('manage-settings');

        $validated = $this->validate([
            'siteName' => ['required', 'string', 'max:100'],
            'siteTagline' => ['nullable', 'string', 'max:150'],
            'logoMediaId' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'faviconMediaId' => ['nullable', 'integer', Rule::exists('media', 'id')],
            'contact' => ['array:'.implode(',', array_keys(self::CONTACT_FIELDS))],
            'contact.address' => ['nullable', 'string', 'max:255'],
            'contact.editorial_email' => ['nullable', 'email', 'max:255'],
            'contact.marketing_email' => ['nullable', 'email', 'max:255'],
            'contact.editorial_phone' => ['nullable', 'string', 'max:30'],
            'contact.marketing_phone' => ['nullable', 'string', 'max:30'],
            'socials' => ['array:'.implode(',', array_keys(self::SOCIAL_FIELDS))],
            'socials.*' => ['nullable', 'url:https,http', 'max:255'],
            'publisher' => ['array:'.implode(',', array_keys(self::PUBLISHER_FIELDS))],
            'publisher.*' => ['nullable', 'string', 'max:500'],
            'footerTitles' => ['array:'.implode(',', array_keys(self::FOOTER_TITLE_FIELDS))],
            'footerTitles.*' => ['nullable', 'string', 'max:40'],
        ], attributes: [
            'siteName' => 'nama situs',
            'siteTagline' => 'slogan',
            'contact.editorial_email' => 'email redaksi',
            'contact.marketing_email' => 'email marketing',
            'socials.*' => 'tautan',
            'footerTitles.*' => 'judul kolom',
        ]);

        $settings->update(SettingsData::fromArray([
            'site_name' => $validated['siteName'],
            'site_tagline' => $validated['siteTagline'],
            'logo_media_id' => $validated['logoMediaId'],
            'favicon_media_id' => $validated['faviconMediaId'],
            'contact' => $this->nullIfBlank($validated['contact'] ?? []),
            'socials' => $this->nullIfBlank($validated['socials'] ?? []),
            'publisher' => $this->nullIfBlank($validated['publisher'] ?? []),
            'footer_titles' => $this->nullIfBlank($validated['footerTitles'] ?? []),
        ]));

        $this->dispatch('toast', message: 'Pengaturan tersimpan.', type: 'success');
    }

    #[Computed]
    public function logo(): ?Media
    {
        return $this->logoMediaId ? Media::find($this->logoMediaId) : null;
    }

    #[Computed]
    public function favicon(): ?Media
    {
        return $this->faviconMediaId ? Media::find($this->faviconMediaId) : null;
    }

    public function render(): View
    {
        return view('livewire.dashboard.settings.index');
    }

    /**
     * @param  array<string, string>  $fields
     * @param  array<string, mixed>|null  $values
     * @return array<string, string>
     */
    private function valuesFor(array $fields, ?array $values): array
    {
        return array_map(fn (string $key): string => (string) ($values[$key] ?? ''), array_combine(array_keys($fields), array_keys($fields)));
    }

    /**
     * @param  array<string, string|null>  $values
     * @return array<string, string|null>
     */
    private function nullIfBlank(array $values): array
    {
        return array_map(fn (?string $value): ?string => filled($value) ? $value : null, $values);
    }
}
