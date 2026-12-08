<?php

namespace App\Services;

use Dom\HTMLDocument;

/**
 * Internal links stay followable; external links get nofollow. "www." is ignored when comparing hosts.
 */
class LinkRelNormalizer
{
    private const EXTERNAL_LINK_REL = 'noopener noreferrer nofollow';

    private ?string $appHost;

    public function __construct()
    {
        $this->appHost = $this->bareHost(parse_url((string) config('app.url'), PHP_URL_HOST));
    }

    public function normalize(HTMLDocument $document): void
    {
        foreach ($document->querySelectorAll('a') as $link) {
            if ($this->isInternal((string) $link->getAttribute('href'))) {
                $link->removeAttribute('rel');
                $link->removeAttribute('target');
            } else {
                $link->setAttribute('rel', self::EXTERNAL_LINK_REL);
            }
        }
    }

    public function isInternal(string $href): bool
    {
        if (str_starts_with($href, '#') || (str_starts_with($href, '/') && ! str_starts_with($href, '//'))) {
            return true;
        }

        $host = $this->bareHost(parse_url($href, PHP_URL_HOST));

        return $host !== null && $host === $this->appHost;
    }

    private function bareHost(mixed $host): ?string
    {
        return is_string($host) && $host !== '' ? (string) preg_replace('/^www\./', '', strtolower($host)) : null;
    }
}
