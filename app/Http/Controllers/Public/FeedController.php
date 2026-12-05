<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\SitemapService;
use Illuminate\Http\Response;

class FeedController extends Controller
{
    public function __construct(private SitemapService $sitemaps) {}

    public function sitemap(): Response
    {
        return $this->xml($this->sitemaps->sitemap());
    }

    public function newsSitemap(): Response
    {
        return $this->xml($this->sitemaps->newsSitemap());
    }

    public function rss(): Response
    {
        return $this->xml($this->sitemaps->feed(), 'application/rss+xml; charset=UTF-8');
    }

    public function llms(): Response
    {
        return response($this->sitemaps->llms(), 200, ['Content-Type' => 'text/markdown; charset=UTF-8']);
    }

    public function robots(): Response
    {
        return response($this->sitemaps->robots(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    private function xml(string $content, string $type = 'application/xml; charset=UTF-8'): Response
    {
        return response($content, 200, ['Content-Type' => $type]);
    }
}
