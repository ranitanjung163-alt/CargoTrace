<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NewsService
{
    /**
     * Supported global news categories and display labels.
     */
    public function getCategories(): array
    {
        return [
            'world' => 'Top World News',
            'business' => 'Business & Global Trade',
            'logistics' => 'Maritime & Supply Chain',
            'asia_id' => 'Indonesia & Asia',
            'technology' => 'Technology & Innovation',
        ];
    }

    /**
     * Get live or cached real-time worldwide news articles by category or search query.
     */
    public function getNews(string $category = 'world', ?string $search = null, bool $forceRefresh = false): array
    {
        $categories = $this->getCategories();
        $category = array_key_exists($category, $categories) ? $category : 'world';
        $cleanSearch = $search !== null ? trim(preg_replace('/\s+/', ' ', $search)) : '';

        $cacheIdentifier = $cleanSearch !== ''
            ? 'search_' . md5(strtolower($cleanSearch))
            : 'cat_' . $category;

        $cacheKey = "world_news_{$cacheIdentifier}";
        $lastKnownKey = "world_news_last_known_{$cacheIdentifier}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['status'] ?? '') === 'available' && ! empty($cached['articles'])) {
            return $cached;
        }

        $feeds = $this->resolveFeeds($category, $cleanSearch);
        $articles = $this->fetchAndParseFeeds($feeds, $category);

        if (! empty($articles)) {
            $articles = array_slice($articles, 0, 30);
            $articles = $this->enrichMissingImages($articles);

            $payload = [
                'status' => 'available',
                'category' => $category,
                'category_label' => $cleanSearch !== '' ? "Search: {$cleanSearch}" : $categories[$category],
                'query' => $cleanSearch,
                'articles' => $articles,
                'total' => count($articles),
                'sources' => array_values(array_unique(array_column($feeds, 'source'))),
                'updated_at' => now()->toIso8601String(),
                'is_stale' => false,
                'notice' => 'Live worldwide news loaded from international news feeds.',
            ];

            Cache::put($cacheKey, $payload, now()->addMinutes(10));
            Cache::put($lastKnownKey, $payload, now()->addDays(7));

            return $payload;
        }

        $lastKnown = Cache::get($lastKnownKey);
        if (is_array($lastKnown) && ! empty($lastKnown['articles'])) {
            $lastKnown['status'] = 'stale';
            $lastKnown['is_stale'] = true;
            $lastKnown['notice'] = 'Showing cached global news recorded at ' . ($lastKnown['updated_at'] ?? 'earlier') . '.';

            return $lastKnown;
        }

        return [
            'status' => 'unavailable',
            'category' => $category,
            'category_label' => $cleanSearch !== '' ? "Search: {$cleanSearch}" : $categories[$category],
            'query' => $cleanSearch,
            'articles' => [],
            'total' => 0,
            'sources' => [],
            'updated_at' => now()->toIso8601String(),
            'is_stale' => false,
            'notice' => 'Live worldwide news feeds are currently unreachable. Please check your internet connection and click refresh.',
        ];
    }

    /**
     * Resolve RSS feed endpoints for the selected category or search query.
     *
     * @return array<int, array{url: string, source: string}>
     */
    protected function resolveFeeds(string $category, string $search): array
    {
        if ($search !== '') {
            $encoded = urlencode($search);

            return [
                [
                    'url' => "https://news.google.com/rss/search?q={$encoded}&hl=en-US&gl=US&ceid=US:en",
                    'source' => 'Google News Global',
                ],
                [
                    'url' => "https://news.google.com/rss/search?q={$encoded}&hl=id&gl=ID&ceid=ID:id",
                    'source' => 'Google News ID',
                ],
            ];
        }

        return match ($category) {
            'business' => [
                ['url' => 'https://feeds.bbci.co.uk/news/business/rss.xml', 'source' => 'BBC Business'],
                ['url' => 'https://rss.nytimes.com/services/xml/rss/nyt/Business.xml', 'source' => 'The New York Times'],
                ['url' => 'https://www.cnbc.com/id/100727362/device/rss/rss.html', 'source' => 'CNBC World'],
            ],
            'logistics' => [
                ['url' => 'https://gcaptain.com/feed/', 'source' => 'gCaptain Maritime'],
                ['url' => 'https://theloadstar.com/feed/', 'source' => 'The Loadstar'],
                ['url' => 'https://feeds.bbci.co.uk/news/business/rss.xml', 'source' => 'BBC Business'],
            ],
            'asia_id' => [
                ['url' => 'https://www.cnnindonesia.com/internasional/rss', 'source' => 'CNN Indonesia'],
                ['url' => 'https://www.cnnindonesia.com/nasional/rss', 'source' => 'CNN Indonesia'],
                ['url' => 'https://feeds.bbci.co.uk/indonesia/rss.xml', 'source' => 'BBC Indonesia'],
                ['url' => 'https://feeds.bbci.co.uk/news/world/asia/rss.xml', 'source' => 'BBC Asia'],
            ],
            'technology' => [
                ['url' => 'https://feeds.bbci.co.uk/news/technology/rss.xml', 'source' => 'BBC Technology'],
                ['url' => 'https://rss.nytimes.com/services/xml/rss/nyt/Technology.xml', 'source' => 'The New York Times'],
            ],
            default => [
                ['url' => 'https://feeds.bbci.co.uk/news/world/rss.xml', 'source' => 'BBC World'],
                ['url' => 'https://www.theguardian.com/world/rss', 'source' => 'The Guardian'],
                ['url' => 'https://rss.nytimes.com/services/xml/rss/nyt/World.xml', 'source' => 'The New York Times'],
                ['url' => 'https://www.aljazeera.com/xml/rss/all.xml', 'source' => 'Al Jazeera'],
            ],
        };
    }

    /**
     * Fetch multiple RSS feeds concurrently, parse items, deduplicate, and sort newest first.
     */
    protected function fetchAndParseFeeds(array $feeds, string $category): array
    {
        $responses = [];

        try {
            $responses = Http::pool(function ($pool) use ($feeds) {
                $requests = [];
                foreach ($feeds as $idx => $feed) {
                    $requests[$idx] = $pool->as((string) $idx)
                        ->withHeaders([
                            'User-Agent' => 'WorldCargo360/1.0 (+https://cargotrace.app)',
                            'Accept' => 'application/rss+xml, application/xml, text/xml;q=0.9, */*;q=0.8',
                        ])
                        ->timeout(5)
                        ->get($feed['url']);
                }

                return $requests;
            });
        } catch (\Throwable $e) {
            Log::info('NewsService pool failed: ' . $e->getMessage());

            return [];
        }

        $articles = [];
        $seenTitles = [];
        $seenLinks = [];

        foreach ($feeds as $idx => $feed) {
            $response = $responses[(string) $idx] ?? null;
            if (! $response || $response instanceof \Throwable || ! $response->successful()) {
                continue;
            }

            $body = $response->body();
            if (! is_string($body) || trim($body) === '') {
                continue;
            }

            $parsed = $this->parseRssXml($body, $feed['source'], $category);
            foreach ($parsed as $article) {
                $titleKey = strtolower(preg_replace('/[^a-z0-9]+/i', '', $article['title']));
                $linkKey = $article['url'];

                if ($titleKey === '' || isset($seenTitles[$titleKey]) || isset($seenLinks[$linkKey])) {
                    continue;
                }

                $seenTitles[$titleKey] = true;
                $seenLinks[$linkKey] = true;
                $articles[] = $article;
            }
        }

        usort($articles, fn (array $a, array $b) => $b['published_ts'] <=> $a['published_ts']);

        return $articles;
    }

    /**
     * Parse RSS 2.0 XML payload into normalized article arrays.
     */
    protected function parseRssXml(string $xmlContent, string $defaultSource, string $category): array
    {
        $prevUseErrors = libxml_use_internal_errors(true);

        try {
            $xml = simplexml_load_string($xmlContent, 'SimpleXMLElement', LIBXML_NOCDATA);
            if ($xml === false || ! isset($xml->channel->item)) {
                return [];
            }

            $items = [];
            $count = 0;

            foreach ($xml->channel->item as $item) {
                if ($count >= 15) {
                    break;
                }

                $rawTitle = html_entity_decode(trim((string) $item->title), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $rawLink = trim((string) $item->link);

                if ($rawTitle === '' || ! $this->isValidHttpUrl($rawLink)) {
                    continue;
                }

                // Extract publisher source if embedded (Google News provides <source> and "Title - Publisher")
                $itemSource = trim((string) $item->source);
                if ($itemSource !== '' && str_ends_with($rawTitle, ' - ' . $itemSource)) {
                    $rawTitle = trim(substr($rawTitle, 0, -strlen(' - ' . $itemSource)));
                }
                $sourceName = $itemSource !== '' ? $itemSource : $defaultSource;

                // Clean summary description
                $rawDesc = html_entity_decode(strip_tags((string) $item->description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $cleanDesc = trim(preg_replace('/\s+/', ' ', $rawDesc));
                if (strlen($cleanDesc) > 220) {
                    $cleanDesc = rtrim(substr($cleanDesc, 0, 217)) . '...';
                }
                // Avoid repeating exact title as Google News descriptions often do
                if (str_starts_with(strtolower($cleanDesc), strtolower(substr($rawTitle, 0, 40))) && strlen($cleanDesc) <= strlen($rawTitle) + strlen($sourceName) + 15) {
                    $cleanDesc = '';
                }

                // Extract thumbnail image if present
                $imageUrl = $this->extractImageUrl($item);

                // Parse publication date to UTC ISO-8601
                $pubStr = trim((string) $item->pubDate);
                $timestamp = $pubStr !== '' ? strtotime($pubStr) : false;
                if ($timestamp === false) {
                    $timestamp = time();
                }

                $items[] = [
                    'title' => $rawTitle,
                    'description' => $cleanDesc,
                    'url' => $rawLink,
                    'source' => $sourceName,
                    'image' => $imageUrl,
                    'category' => $category,
                    'published_at' => gmdate('c', $timestamp),
                    'published_ts' => $timestamp,
                ];

                $count++;
            }

            return $items;
        } catch (\Throwable $e) {
            Log::info('NewsService XML parse warning: ' . $e->getMessage());

            return [];
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prevUseErrors);
        }
    }

    /**
     * Extract highest-resolution image URL from media:content, media:thumbnail, enclosure, or HTML description.
     */
    protected function extractImageUrl(\SimpleXMLElement $item): ?string
    {
        $media = $item->children('media', true);

        // 1. Check media:content (prefer widest available rendition, e.g. 700px Guardian image)
        if (isset($media->content)) {
            $bestUrl = null;
            $bestWidth = -1;

            foreach ($media->content as $mc) {
                $attrs = $mc->attributes();
                $url = isset($attrs['url']) ? $this->cleanImageUrl((string) $attrs['url']) : '';
                $medium = isset($attrs['medium']) ? strtolower((string) $attrs['medium']) : '';
                $type = isset($attrs['type']) ? strtolower((string) $attrs['type']) : '';
                $width = isset($attrs['width']) ? (int) $attrs['width'] : 0;

                if ($this->isValidHttpUrl($url) && ($medium === '' || $medium === 'image') && ($type === '' || str_starts_with($type, 'image/'))) {
                    if ($width > $bestWidth || $bestUrl === null) {
                        $bestWidth = $width;
                        $bestUrl = $url;
                    }
                }
            }

            if ($bestUrl !== null) {
                return $bestUrl;
            }
        }

        // 2. Check media:thumbnail
        if (isset($media->thumbnail)) {
            foreach ($media->thumbnail as $mt) {
                $attrs = $mt->attributes();
                $url = isset($attrs['url']) ? $this->cleanImageUrl((string) $attrs['url']) : '';
                if ($this->isValidHttpUrl($url)) {
                    return $this->upgradeThumbnailResolution($url);
                }
            }
        }

        // 3. Check enclosure
        if (isset($item->enclosure)) {
            $attrs = $item->enclosure->attributes();
            $url = isset($attrs['url']) ? $this->cleanImageUrl((string) $attrs['url']) : '';
            $type = isset($attrs['type']) ? strtolower((string) $attrs['type']) : '';
            if ($this->isValidHttpUrl($url) && ($type === '' || str_starts_with($type, 'image/'))) {
                return $url;
            }
        }

        // 4. Fallback: inspect <img> tag inside <description> or <content:encoded>
        $contentNs = $item->children('content', true);
        $htmlSources = [(string) $item->description, isset($contentNs->encoded) ? (string) $contentNs->encoded : ''];
        foreach ($htmlSources as $html) {
            if ($html !== '' && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $html, $m)) {
                $url = $this->cleanImageUrl($m[1]);
                if ($this->isValidHttpUrl($url)) {
                    return $url;
                }
            }
        }

        return null;
    }

    /**
     * Concurrently enrich articles missing an RSS thumbnail by inspecting og:image / twitter:image metadata.
     */
    protected function enrichMissingImages(array $articles): array
    {
        $indicesToFetch = [];

        foreach ($articles as $idx => $article) {
            if (! empty($article['image'])) {
                continue;
            }

            $url = $article['url'] ?? '';
            $host = strtolower((string) parse_url($url, PHP_URL_HOST));
            if ($url === '' || str_contains($host, 'news.google.com')) {
                continue;
            }

            $ogCacheKey = 'news_og_img_' . md5($url);
            if (Cache::has($ogCacheKey)) {
                $cachedImg = Cache::get($ogCacheKey);
                if (is_string($cachedImg) && $this->isValidHttpUrl($cachedImg)) {
                    $articles[$idx]['image'] = $cachedImg;
                }
                continue;
            }

            $indicesToFetch[] = $idx;
            if (count($indicesToFetch) >= 16) {
                break;
            }
        }

        if (empty($indicesToFetch)) {
            return $articles;
        }

        try {
            $responses = Http::pool(function ($pool) use ($indicesToFetch, $articles) {
                $requests = [];
                foreach ($indicesToFetch as $idx) {
                    $requests[$idx] = $pool->as((string) $idx)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (compatible; WorldCargo360/1.0)',
                            'Accept' => 'text/html,application/xhtml+xml;q=0.9,*/*;q=0.8',
                        ])
                        ->timeout(3)
                        ->get($articles[$idx]['url']);
                }

                return $requests;
            });

            foreach ($indicesToFetch as $idx) {
                $response = $responses[(string) $idx] ?? null;
                $ogCacheKey = 'news_og_img_' . md5($articles[$idx]['url']);
                $extracted = null;

                if ($response && ! ($response instanceof \Throwable) && $response->successful()) {
                    $html = substr($response->body(), 0, 65536);
                    $extracted = $this->extractOgImageFromHtml($html);
                }

                if ($extracted !== null) {
                    $articles[$idx]['image'] = $extracted;
                    Cache::put($ogCacheKey, $extracted, now()->addHours(24));
                } else {
                    Cache::put($ogCacheKey, '', now()->addHours(2));
                }
            }
        } catch (\Throwable $e) {
            Log::info('NewsService og:image enrichment skipped: ' . $e->getMessage());
        }

        return $articles;
    }

    protected function extractOgImageFromHtml(string $html): ?string
    {
        $patterns = [
            '/<meta[^>]+property=["\']og:image(?::secure_url)?["\'][^>]+content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image(?::secure_url)?["\']/i',
            '/<meta[^>]+name=["\']twitter:image(?::src)?["\'][^>]+content=["\']([^"\']+)["\']/i',
            '/<meta[^>]+content=["\']([^"\']+)["\'][^>]+name=["\']twitter:image(?::src)?["\']/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                $candidate = $this->cleanImageUrl($matches[1]);
                if ($this->isValidHttpUrl($candidate)) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    protected function cleanImageUrl(string $url): string
    {
        return trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    protected function upgradeThumbnailResolution(string $url): string
    {
        // BBC iChef serves crisp 800px images via /ace/(standard|ws)/800/
        if (str_contains($url, 'ichef.bbci.co.uk/ace/')) {
            return preg_replace('#/ace/(standard|ws)/\d+/#', '/ace/$1/800/', $url);
        }

        return $url;
    }

    protected function isValidHttpUrl(string $url): bool
    {
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        return in_array($scheme, ['http', 'https'], true);
    }
}
