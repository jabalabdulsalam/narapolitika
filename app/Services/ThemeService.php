<?php

namespace App\Services;

use App\DTOs\Public\ActiveThemeData;
use App\DTOs\ThemeData;
use App\DTOs\ThemeOptionData;
use App\Enums\ThemeOptionType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Public site themes: one folder per theme in resources/js/themes, each with a theme.json manifest.
 * A theme only needs the pages it changes; missing pages and styles come from the default theme.
 */
class ThemeService
{
    public const DEFAULT_THEME = 'default';

    /**
     * Fonts a "font" option may use; loaded from Bunny Fonts.
     */
    public const FONT_FAMILIES = ['Inter', 'Roboto', 'Open Sans', 'Lato', 'Poppins', 'Merriweather', 'Source Serif 4'];

    private const SLUG_PATTERN = '/^[a-z0-9-]+$/';

    private readonly string $path;

    /** @var array<string, ThemeData>|null */
    private ?array $themes = null;

    public function __construct(private SettingService $settings, ?string $path = null)
    {
        $this->path = $path ?? resource_path('js/themes');
    }

    /**
     * @return array<string, ThemeData> Keyed by slug, default theme first.
     */
    public function all(): array
    {
        if ($this->themes !== null) {
            return $this->themes;
        }

        $themes = [];

        foreach (glob($this->path.'/*/theme.json') ?: [] as $manifest) {
            $slug = basename(dirname($manifest));

            if (preg_match(self::SLUG_PATTERN, $slug)) {
                $themes[$slug] = ThemeData::fromManifest($slug, json_decode((string) file_get_contents($manifest), true, flags: JSON_THROW_ON_ERROR));
            }
        }

        uasort($themes, fn (ThemeData $a, ThemeData $b): int => [$a->slug !== self::DEFAULT_THEME, $a->name] <=> [$b->slug !== self::DEFAULT_THEME, $b->name]);

        return $this->themes = $themes;
    }

    public function find(?string $slug): ?ThemeData
    {
        return $this->all()[$slug] ?? null;
    }

    public function active(): ThemeData
    {
        return $this->find($this->settings->get('theme')) ?? $this->all()[self::DEFAULT_THEME];
    }

    public function activate(ThemeData $theme): void
    {
        $this->settings->put('theme', $theme->slug);
    }

    /**
     * Saved values for the theme's options; missing or no-longer-valid values fall back to the manifest default.
     *
     * @return array<string, string|bool>
     */
    public function options(ThemeData $theme): array
    {
        $saved = (array) $this->settings->get("theme_options.{$theme->slug}", []);
        $values = [];

        foreach ($theme->options as $option) {
            $value = $saved[$option->key] ?? null;
            $isValid = $value !== null && Validator::make(['value' => $value], ['value' => $this->rulesFor($option)])->passes();
            $values[$option->key] = $isValid ? $value : $option->default;
        }

        return $values;
    }

    /**
     * @param  array<string, mixed>  $values  Already validated against rules().
     */
    public function saveOptions(ThemeData $theme, array $values): void
    {
        $normalized = [];

        foreach ($theme->options as $option) {
            $value = $values[$option->key] ?? $option->default;
            $normalized[$option->key] = match ($option->type) {
                ThemeOptionType::Boolean => (bool) $value,
                ThemeOptionType::Color => strtolower((string) $value),
                default => (string) $value,
            };
        }

        $this->settings->put('theme_options', [...(array) $this->settings->get('theme_options', []), $theme->slug => $normalized]);
    }

    /**
     * @return array<string, list<mixed>> Validation rules keyed by option key.
     */
    public function rules(ThemeData $theme): array
    {
        $rules = [];

        foreach ($theme->options as $option) {
            $rules[$option->key] = $this->rulesFor($option);
        }

        return $rules;
    }

    public function activeForPublic(): ActiveThemeData
    {
        $theme = $this->active();

        return new ActiveThemeData($theme->slug, $this->options($theme));
    }

    /**
     * CSS custom properties for options that declare a "css" variable. Values are validated, so they are safe to print.
     *
     * @return array<string, string>
     */
    public function cssVariables(ThemeData $theme): array
    {
        $options = $this->options($theme);
        $variables = [];

        foreach ($theme->options as $option) {
            if ($option->css === null || $option->type === ThemeOptionType::Text || $option->type === ThemeOptionType::Boolean) {
                continue;
            }

            $value = (string) $options[$option->key];
            $variables[$option->css] = $option->type === ThemeOptionType::Font ? "'{$value}', ui-sans-serif, system-ui, sans-serif" : $value;
        }

        return $variables;
    }

    /**
     * @return list<string>
     */
    public function fonts(ThemeData $theme): array
    {
        $options = $this->options($theme);
        $fonts = [];

        foreach ($theme->options as $option) {
            if ($option->type === ThemeOptionType::Font) {
                $fonts[] = (string) $options[$option->key];
            }
        }

        return array_values(array_unique($fonts));
    }

    /**
     * Vite entry for the theme's stylesheet, falling back to the default theme's.
     */
    public function styleEntry(ThemeData $theme): string
    {
        return $this->entry($theme, 'theme.css');
    }

    /**
     * Vite entry for an Inertia page component, falling back to the default theme's page.
     */
    public function pageEntry(ThemeData $theme, string $component): string
    {
        return $this->entry($theme, "Pages/{$component}.tsx");
    }

    private function entry(ThemeData $theme, string $file): string
    {
        $slug = is_file("{$this->path}/{$theme->slug}/{$file}") ? $theme->slug : self::DEFAULT_THEME;

        return ltrim(str_replace(base_path(), '', $this->path), '/')."/{$slug}/{$file}";
    }

    /**
     * @return list<mixed>
     */
    private function rulesFor(ThemeOptionData $option): array
    {
        return match ($option->type) {
            ThemeOptionType::Color => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ThemeOptionType::Font => ['required', Rule::in(self::FONT_FAMILIES)],
            ThemeOptionType::Boolean => ['required', 'boolean'],
            ThemeOptionType::Select => ['required', Rule::in(array_map('strval', array_keys($option->choices)))],
            ThemeOptionType::Text => ['nullable', 'string', 'max:255'],
        };
    }
}
