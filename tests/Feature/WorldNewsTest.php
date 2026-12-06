<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NewsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorldNewsTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->admin = User::create([
            'name' => 'Admin User',
            'email' => 'admin@test.com',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->customer = User::create([
            'name' => 'Customer User',
            'email' => 'customer@test.com',
            'password' => Hash::make('secret123'),
            'role' => User::ROLE_CUSTOMER,
        ]);
    }

    protected function fakeRssXml(string $title, string $link, string $pubDate, string $desc = 'Summary description', ?string $source = null): string
    {
        $sourceTag = $source ? "<source>{$source}</source>" : '';

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <title>Test Global Feed</title>
    <item>
      <title>{$title}</title>
      <link>{$link}</link>
      <description>{$desc}</description>
      <pubDate>{$pubDate}</pubDate>
      {$sourceTag}
      <media:thumbnail url="https://example.com/thumb.jpg" />
    </item>
  </channel>
</rss>
XML;
    }

    public function test_unauthenticated_user_cannot_access_world_news(): void
    {
        $this->get('/news')->assertRedirect('/login');
        $this->getJson('/news/feed')->assertStatus(401);
    }

    public function test_authenticated_users_can_view_world_news_page(): void
    {
        Http::fake([
            'feeds.bbci.co.uk/*' => Http::response(
                $this->fakeRssXml('Global Shipping Reaches New Milestone', 'https://example.com/bbc-1', 'Sun, 06 Dec 2026 12:00:00 GMT'),
                200
            ),
            'www.aljazeera.com/*' => Http::response(
                $this->fakeRssXml('International Ports Expand Capacity', 'https://example.com/aj-1', 'Sun, 06 Dec 2026 14:00:00 GMT'),
                200
            ),
            'rss.nytimes.com/*' => Http::response([], 500),
            'www.theguardian.com/*' => Http::response([], 500),
            'news.google.com/*' => Http::response([], 500),
        ]);

        $this->actingAs($this->customer)
            ->get('/news')
            ->assertOk()
            ->assertSee('Real-Time Global News')
            ->assertSee('LIVE REAL-TIME')
            ->assertSee('International Ports Expand Capacity')
            ->assertSee('Global Shipping Reaches New Milestone')
            ->assertSee('category: "world"', false)
            ->assertDontSee('category: &quot;world&quot;', false);

        $this->actingAs($this->admin)
            ->get('/news')
            ->assertOk()
            ->assertSee('Real-Time Global News');
    }

    public function test_live_news_feed_endpoint_supports_categories_search_and_chronological_sort(): void
    {
        Http::fake([
            'gcaptain.com/*' => Http::response(
                $this->fakeRssXml('Container Freight Surge in Asia', 'https://gcaptain.com/freight-1', 'Sun, 06 Dec 2026 15:00:00 GMT', 'Trade routes booming.'),
                200
            ),
            'theloadstar.com/*' => Http::response([], 500),
            'feeds.bbci.co.uk/*' => Http::response(
                $this->fakeRssXml('Older Maritime Report', 'https://example.com/bbc-old', 'Sun, 06 Dec 2026 09:00:00 GMT'),
                200
            ),
            'news.google.com/rss/search*' => Http::response(
                $this->fakeRssXml('Suez Canal Transit Report - Reuters', 'https://news.google.com/rss/articles/suez-1', 'Sun, 06 Dec 2026 15:00:00 GMT', 'Suez shipping update.', 'Reuters'),
                200
            ),
        ]);

        $catResponse = $this->actingAs($this->customer)
            ->getJson('/news/feed?category=logistics');

        $catResponse->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('category', 'logistics')
            ->assertJsonPath('articles.0.title', 'Container Freight Surge in Asia')
            ->assertJsonPath('articles.0.source', 'gCaptain Maritime')
            ->assertJsonPath('articles.1.title', 'Older Maritime Report');

        $searchResponse = $this->actingAs($this->customer)
            ->getJson('/news/feed?category=world&q=Suez+Canal');

        $searchResponse->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('query', 'Suez Canal');
    }

    public function test_news_service_extracts_largest_media_content_and_enriches_og_image(): void
    {
        $guardianStyleRss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/">
  <channel>
    <item>
      <title>Guardian Story With Multi Size Images</title>
      <link>https://www.theguardian.com/world/story-1</link>
      <description>Summary text</description>
      <pubDate>Sun, 06 Dec 2026 12:00:00 GMT</pubDate>
      <media:content width="140" url="https://i.guim.co.uk/small.jpg" />
      <media:content width="700" url="https://i.guim.co.uk/large.jpg?w=700&amp;q=85" />
    </item>
  </channel>
</rss>
XML;

        $aljazeeraNoImgRss = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <title>Al Jazeera Story Needs OG Image</title>
      <link>https://www.aljazeera.com/news/story-2</link>
      <description>Summary text</description>
      <pubDate>Sun, 06 Dec 2026 13:00:00 GMT</pubDate>
    </item>
  </channel>
</rss>
XML;

        Http::fake([
            'feeds.bbci.co.uk/*' => Http::response([], 500),
            'rss.nytimes.com/*' => Http::response([], 500),
            'www.theguardian.com/world/rss' => Http::response($guardianStyleRss, 200),
            'www.aljazeera.com/xml/rss/all.xml' => Http::response($aljazeeraNoImgRss, 200),
            'www.aljazeera.com/news/story-2' => Http::response('<html><head><meta property="og:image" content="https://www.aljazeera.com/wp-content/uploads/hero.jpg?w=1200&amp;q=80"></head></html>', 200),
        ]);

        $service = app(NewsService::class);
        $result = $service->getNews('world', null, true);

        $this->assertSame('available', $result['status']);
        $this->assertCount(2, $result['articles']);
        $this->assertSame('https://www.aljazeera.com/wp-content/uploads/hero.jpg?w=1200&q=80', $result['articles'][0]['image']);
        $this->assertSame('https://i.guim.co.uk/large.jpg?w=700&q=85', $result['articles'][1]['image']);
    }

    public function test_news_service_falls_back_to_stale_cache_and_unavailable_state(): void
    {
        Http::fake([
            '*' => Http::sequence()
                ->push($this->fakeRssXml('Cached World Story', 'https://example.com/cached', 'Sun, 06 Dec 2026 10:00:00 GMT'), 200)
                ->push([], 500)
                ->push([], 500)
                ->push([], 500)
                ->push([], 500)
                ->push([], 500)
                ->push([], 500)
                ->push([], 500)
                ->push([], 500),
        ]);

        $service = app(NewsService::class);

        // Prime cache
        $live = $service->getNews('technology', null, true);
        $this->assertSame('available', $live['status']);
        $this->assertCount(1, $live['articles']);

        // Subsequent force-refresh failure serves stale cache
        $stale = $service->getNews('technology', null, true);
        $this->assertSame('stale', $stale['status']);
        $this->assertTrue($stale['is_stale']);
        $this->assertSame('Cached World Story', $stale['articles'][0]['title']);

        // Uncached category failing all feeds returns 503 unavailable
        $this->actingAs($this->customer)
            ->getJson('/news/feed?category=business')
            ->assertStatus(503)
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonCount(0, 'articles');
    }

    public function test_news_feed_validates_category(): void
    {
        $this->actingAs($this->customer)
            ->getJson('/news/feed?category=nonexistent_topic')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['category']);
    }
}
