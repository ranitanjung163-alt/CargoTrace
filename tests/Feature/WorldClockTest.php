<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\WorldClockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class WorldClockTest extends TestCase
{
    use RefreshDatabase;

    protected User $customer;
    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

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

    public function test_unauthenticated_user_cannot_access_world_clock(): void
    {
        $this->get('/world-clock')->assertRedirect('/login');
        $this->getJson('/world-clock/zones')->assertStatus(401);
        $this->postJson('/world-clock/convert', [
            'datetime' => '2026-12-06T12:00',
            'from_timezone' => 'Asia/Jakarta',
            'to_timezone' => 'Asia/Tokyo',
        ])->assertStatus(401);
    }

    public function test_authenticated_users_can_view_world_clock_with_global_countries(): void
    {
        $this->actingAs($this->customer)
            ->get('/world-clock')
            ->assertOk()
            ->assertSee('World Clock &amp; Global Timezones', false)
            ->assertSee('Indonesia')
            ->assertSee('Japan')
            ->assertSee('United Kingdom')
            ->assertSee('United States')
            ->assertSee('Asia/Jakarta')
            ->assertDontSee('&quot;Asia/Jakarta&quot;', false);

        $this->actingAs($this->admin)
            ->get('/world-clock')
            ->assertOk()
            ->assertSee('Global Timezone Converter');
    }

    public function test_world_clock_service_covers_more_than_200_countries(): void
    {
        $service = app(WorldClockService::class);
        $zones = $service->getAllTimezones();
        $countries = array_unique(array_column($zones, 'country_code'));

        $this->assertGreaterThan(200, count($countries));
        $this->assertGreaterThan(350, count($zones));
    }

    public function test_world_clock_zones_endpoint_supports_search_and_region_filtering(): void
    {
        $searchRes = $this->actingAs($this->customer)
            ->getJson('/world-clock/zones?q=Jakarta');

        $searchRes->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('zones.0.country_code', 'ID')
            ->assertJsonPath('zones.0.timezone', 'Asia/Jakarta');

        $regionRes = $this->actingAs($this->customer)
            ->getJson('/world-clock/zones?region=Europe');

        $regionRes->assertOk()
            ->assertJsonPath('status', 'available');

        $zones = $regionRes->json('zones');
        $this->assertNotEmpty($zones);
        foreach ($zones as $z) {
            $this->assertSame('Europe', $z['region']);
        }
    }

    public function test_world_clock_timezone_conversion_is_accurate_and_validates_inputs(): void
    {
        // Asia/Jakarta (UTC+7) -> Asia/Tokyo (UTC+9) = +2 hours
        $res = $this->actingAs($this->customer)
            ->postJson('/world-clock/convert', [
                'datetime' => '2026-12-06T23:00',
                'from_timezone' => 'Asia/Jakarta',
                'to_timezone' => 'Asia/Tokyo',
            ]);

        $res->assertOk()
            ->assertJsonPath('target_time', '01:00:00')
            ->assertJsonPath('offset_diff_hours', 2)
            ->assertJsonPath('day_diff', 1);

        // Invalid timezone must fail validation (422)
        $this->actingAs($this->customer)
            ->postJson('/world-clock/convert', [
                'datetime' => '2026-12-06T12:00',
                'from_timezone' => 'Invalid/Zone',
                'to_timezone' => 'Asia/Tokyo',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['from_timezone']);
    }
}
