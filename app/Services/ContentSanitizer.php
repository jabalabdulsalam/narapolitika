<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

class ContentSanitizer
{
    private const YOUTUBE_EMBED_PATTERN = '#^https://(www\.)?youtube(-nocookie)?\.com/embed/[A-Za-z0-9_-]{6,20}(\?[A-Za-z0-9_=&;-]*)?$#';

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);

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
            ->allowElement('a', ['href', 'target', 'rel'])
            ->allowElement('figure')
            ->allowElement('figcaption')
            ->allowElement('img', ['src', 'alt', 'width', 'height'])
            ->allowElement('div', ['data-youtube-video'])
            ->allowElement('iframe', ['src', 'width', 'height', 'allowfullscreen'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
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
        return (string) preg_replace(
            ['#<iframe(?![^>]*\ssrc=)[^>]*>\s*</iframe>#i', '#<img(?![^>]*\ssrc=)[^>]*>#i'],
            '',
            $clean,
        );
    }
}
