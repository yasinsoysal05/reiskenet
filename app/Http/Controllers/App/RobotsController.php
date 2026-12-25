<?php

namespace App\Http\Controllers\App;

use App\Helpers\SeoHelper;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /** @var list<string> */
    private const SCRAPER_AGENTS = [
        'HTTrack',
        'wget',
        'Teleport',
        'WebCopier',
    ];

    /** @var list<string> */
    private const AI_CRAWLERS = [
        'GPTBot',
        'ChatGPT-User',
        'ClaudeBot',
        'Claude-Web',
        'anthropic-ai',
        'PerplexityBot',
        'Google-Extended',
        'CCBot',
        'cohere-ai',
        'FacebookBot',
        'meta-externalagent',
    ];

    /** @var list<string> */
    private const SEARCH_ENGINES = [
        'Googlebot',
        'Googlebot-Image',
        'Googlebot-News',
        'Googlebot-Video',
        'Bingbot',
        'DuckDuckBot',
        'Yandex',
        'Applebot',
        'Slurp',
    ];

    /** @var list<string> */
    private const DATA_CRAWLERS = [
        'Bytespider',
        'Diffbot',
        'PetalBot',
        'SemrushBot',
        'AhrefsBot',
        'MJ12bot',
        'DotBot',
    ];

    public function __invoke(): Response
    {
        $lines = [];

        if (! SeoHelper::isIndexingEnabled()) {
            $lines[] = 'User-agent: *';
            $lines[] = 'Disallow: /';
            $lines[] = '';

            return $this->plainResponse($lines);
        }

        $lines[] = 'User-agent: *';
        $lines[] = 'Allow: /';
        $lines = array_merge($lines, $this->publicDisallowRules());
        $lines[] = '';

        if (SeoHelper::isSitemapEnabled()) {
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
            foreach (\App\Support\Locales::withContent() as $locale) {
                $lines[] = 'Sitemap: '.url('/sitemap-'.$locale.'.xml');
            }
            $lines[] = '';
        }

        $lines[] = '# Block Scraper Tools';
        foreach (self::SCRAPER_AGENTS as $agent) {
            $lines[] = 'User-agent: '.$agent;
            $lines[] = 'Disallow: /';
            $lines[] = '';
        }

        $lines[] = '# AI Crawlers (GEO)';
        $lines = array_merge($lines, $this->allowAllRules(self::AI_CRAWLERS));

        $lines[] = '# Search Engines';
        $lines = array_merge($lines, $this->allowAllRules(self::SEARCH_ENGINES));

        $lines[] = '# Data Crawlers';
        $lines = array_merge($lines, $this->allowAllRules(self::DATA_CRAWLERS));

        return $this->plainResponse($lines);
    }

    /**
     * Paths disallowed for generic crawlers (not admin/account for named bots below).
     *
     * @return list<string>
     */
    private function publicDisallowRules(): array
    {
        return [
            'Disallow: /*?replytocom',
            'Disallow: /admin/',
            'Disallow: /admin',
            'Disallow: /account/',
            'Disallow: /register',
            'Disallow: /forgot-password',
            'Disallow: /reset-password',
            'Disallow: /password-reset',
            'Disallow: /account-activate',
            'Disallow: /*?s=',
            'Disallow: /laravel-filemanager/',
            'Disallow: /clear',
            'Disallow: /shop/cart',
            'Disallow: /shop/favorites',
        ];
    }

    /**
     * @param  list<string>  $agents
     * @return list<string>
     */
    private function allowAllRules(array $agents): array
    {
        $lines = [];
        foreach ($agents as $agent) {
            $lines[] = 'User-agent: '.$agent;
            $lines[] = 'Allow: /';
            $lines[] = '';
        }

        return $lines;
    }

    /**
     * @param  list<string>  $lines
     */
    private function plainResponse(array $lines): Response
    {
        $body = rtrim(implode("\n", $lines))."\n";

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }
}
