<?php

namespace App\Services;

use Dom\Element;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

class ContentSanitizer
{
    private const YOUTUBE_EMBED_PATTERN = '#^https://(www\.)?youtube(-nocookie)?\.com/embed/[A-Za-z0-9_-]{6,20}(\?[A-Za-z0-9_=&;-]*)?$#';

    private const EXTERNAL_LINK_REL = 'noopener noreferrer nofollow';

    private HtmlSanitizer $sanitizer;

    private ?string $appHost;

    public function __construct()
    {
        $appHost = $this->appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: null;

        $config = (new HtmlSanitizerConfig)
            ->allowElement('p')
            ->allowElement('br')
            ->allowElement('h2')
            ->allowElement('h3')
            ->allowElement('h4')
            ->allowElement('strong')
            ->allowElement('b')
            ->allowElement('em')
            ->allowElement('i')
            ->allowElement('u')
            ->allowElement('s')
            ->allowElement('code')
            ->allowElement('pre')
            ->allowElement('hr')
            ->allowElement('ul')
            ->allowElement('ol')
            ->allowElement('li')
            ->allowElement('blockquote')
            ->allowElement('a', ['href', 'target'])
            ->allowElement('figure')
            ->allowElement('figcaption')
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('div', ['data-youtube-video'])
            ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen'])
            ->allowElement('aside', ['data-article-id'])
            ->allowLinkSchemes(['https', 'http', 'mailto'])
            ->allowRelativeLinks()
            ->allowMediaSchemes(['https', 'http'])
            ->allowMediaHosts(array_values(array_filter([$appHost, 'youtube.com', 'youtube-nocookie.com'])))
            ->allowRelativeMedias()
            ->withAttributeSanitizer(new class(self::YOUTUBE_EMBED_PATTERN) implements AttributeSanitizerInterface
            {
                public function __construct(private string $pattern) {}

                public function getSupportedElements(): ?array
                {
                    return ['iframe'];
                }

                public function getSupportedAttributes(): ?array
                {
                    return ['src'];
                }

                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return preg_match($this->pattern, $value) === 1 ? $value : null;
                }
            })
            ->withAttributeSanitizer(new class implements AttributeSanitizerInterface
            {
                public function getSupportedElements(): ?array
                {
                    return ['aside'];
                }

                public function getSupportedAttributes(): ?array
                {
                    return ['data-article-id'];
                }

                public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
                {
                    return ctype_digit($value) && (int) $value > 0 ? $value : null;
                }
            })
            ->withMaxInputLength(-1);

        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): string
    {
        if (blank($html)) {
            return '';
        }

        $clean = $this->sanitizer->sanitize($html);

        // Drop media whose src was rejected by the host or YouTube allowlist.
        $clean = (string) preg_replace(
            ['#<iframe(?![^>]*\ssrc=)[^>]*>\s*</iframe>#i', '#<img(?![^>]*\ssrc=)[^>]*>#i'],
            '',
            $clean,
        );

        return $this->normalizeLinksAndAsides($clean);
    }

    /**
     * Internal links stay followable; external ones get nofollow. "Baca Juga" asides keep only
     * their article id and plain-text title (the title is for the editor; the public page re-renders it).
     */
    private function normalizeLinksAndAsides(string $html): string
    {
        if (! str_contains($html, '<a') && ! str_contains($html, '<aside')) {
            return $html;
        }

        $document = HtmlFragment::parse($html);

        foreach ($document->querySelectorAll('a') as $link) {
            if ($this->isInternal((string) $link->getAttribute('href'))) {
                $link->removeAttribute('rel');
                $link->removeAttribute('target');
            } else {
                $link->setAttribute('rel', self::EXTERNAL_LINK_REL);
            }
        }

        foreach ($document->querySelectorAll('aside') as $aside) {
            /** @var Element $aside */
            if (! $aside->hasAttribute('data-article-id')) {
                $aside->remove();

                continue;
            }

            $aside->textContent = trim((string) preg_replace('/\s+/', ' ', (string) $aside->textContent));
        }

        return HtmlFragment::toHtml($document);
    }

    private function isInternal(string $href): bool
    {
        if (str_starts_with($href, '#') || (str_starts_with($href, '/') && ! str_starts_with($href, '//'))) {
            return true;
        }

        $host = parse_url($href, PHP_URL_HOST);

        return $host !== null && $host !== false && $this->appHost !== null && strcasecmp($host, $this->appHost) === 0;
    }
}
