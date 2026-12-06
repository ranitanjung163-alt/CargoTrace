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
            'news.google.com/rss/search*' => Http::response(
                $this->fakeRssXml('Container Freight Surge in Asia - Reuters', 'https://example.com/freight-1', 'Sun, 06 Dec 2026 15:00:00 GMT', 'Trade routes booming.', 'Reuters'),
                200
            ),
            'feeds.bbci.co.uk/*' => Http::response(
                $this->fakeRssXml('Older Maritime Report', 'https://example.com/bbc-old', 'Sun, 06 Dec 2026 09:00:00 GMT'),
                200
            ),
        ]);

        $catResponse = $this->actingAs($this->customer)
            ->getJson('/news/feed?category=logistics');

        $catResponse->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('category', 'logistics')
            ->assertJsonPath('articles.0.title', 'Container Freight Surge in Asia')
            ->assertJsonPath('articles.0.source', 'Reuters')
            ->assertJsonPath('articles.1.title', 'Older Maritime Report');

        $searchResponse = $this->actingAs($this->customer)
            ->getJson('/news/feed?category=world&q=Suez+Canal');

        $searchResponse->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('query', 'Suez Canal');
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
