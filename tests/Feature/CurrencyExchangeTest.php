<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\CurrencyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CurrencyExchangeTest extends TestCase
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

    public function test_unauthenticated_user_cannot_access_currency_exchange(): void
    {
        $this->get('/currency')->assertRedirect('/login');
        $this->getJson('/currency/rates')->assertStatus(401);
        $this->postJson('/currency/convert', [
            'amount' => 100,
            'from' => 'USD',
            'to' => 'IDR',
        ])->assertStatus(401);
    }

    public function test_authenticated_users_can_view_currency_exchange_page(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'base_code' => 'USD',
                'time_last_update_unix' => 1796515200,
                'rates' => [
                    'USD' => 1,
                    'IDR' => 16250.5,
                    'EUR' => 0.92,
                    'SGD' => 1.34,
                ],
            ], 200),
        ]);

        $this->actingAs($this->customer)
            ->get('/currency')
            ->assertOk()
            ->assertSee('Real-Time Currency Exchange')
            ->assertSee('LIVE REAL-TIME')
            ->assertSee('16,250,500.00')
            ->assertSee('from: "USD"', false)
            ->assertSee('to: "IDR"', false)
            ->assertDontSee('from: &quot;USD&quot;', false);

        $this->actingAs($this->customer)
            ->get('/currency?amount=1&from=USD&to=JPY')
            ->assertOk()
            ->assertSee('from: "USD"', false)
            ->assertSee('to: "JPY"', false);

        $this->actingAs($this->admin)
            ->get('/currency')
            ->assertOk()
            ->assertSee('Currency Converter');
    }

    public function test_real_time_currency_rates_and_conversion_endpoint(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([
                'result' => 'success',
                'base_code' => 'USD',
                'time_last_update_unix' => 1796515200,
                'rates' => [
                    'USD' => 1,
                    'IDR' => 16000,
                    'EUR' => 0.95,
                    'JPY' => 150.25,
                ],
            ], 200),
        ]);

        $ratesResponse = $this->actingAs($this->customer)
            ->getJson('/currency/rates?base=USD');

        $ratesResponse->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('base', 'USD')
            ->assertJsonPath('rates.IDR', 16000);

        $convertResponse = $this->actingAs($this->customer)
            ->postJson('/currency/convert', [
                'amount' => 250,
                'from' => 'USD',
                'to' => 'IDR',
            ]);

        $convertResponse->assertOk()
            ->assertJsonPath('status', 'available')
            ->assertJsonPath('from', 'USD')
            ->assertJsonPath('to', 'IDR')
            ->assertJsonPath('rate', 16000)
            ->assertJsonPath('converted_amount', 4000000);
    }

    public function test_currency_service_uses_secondary_api_when_primary_fails(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([], 503),
            'api.frankfurter.app/*' => Http::response([
                'amount' => 1.0,
                'base' => 'USD',
                'date' => '2026-12-06',
                'rates' => [
                    'EUR' => 0.91,
                    'IDR' => 16100,
                ],
            ], 200),
        ]);

        $service = app(CurrencyService::class);
        $result = $service->convert(100, 'USD', 'IDR');

        $this->assertSame('available', $result['status']);
        $this->assertSame('Frankfurter ECB (Real-Time)', $result['source']);
        $this->assertEquals(1610000.0, $result['converted_amount']);
    }

    public function test_currency_service_falls_back_to_stale_cache_when_offline(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::sequence()
                ->push([
                    'result' => 'success',
                    'base_code' => 'USD',
                    'time_last_update_unix' => 1796515200,
                    'rates' => ['USD' => 1, 'IDR' => 15900],
                ], 200)
                ->push([], 500),
            'api.frankfurter.app/*' => Http::response([], 500),
        ]);

        $service = app(CurrencyService::class);

        // Prime cache with live data
        $live = $service->getRates('USD', true);
        $this->assertSame('available', $live['status']);

        // Force refresh while both APIs fail -> should serve stale last known rates
        $stale = $service->getRates('USD', true);
        $this->assertSame('stale', $stale['status']);
        $this->assertTrue($stale['is_stale']);
        $this->assertEquals(15900.0, $stale['rates']['IDR']);
    }

    public function test_currency_service_returns_unavailable_when_all_apis_fail_without_cache(): void
    {
        Http::fake([
            'open.er-api.com/*' => Http::response([], 500),
            'api.frankfurter.app/*' => Http::response([], 500),
        ]);

        $response = $this->actingAs($this->customer)
            ->postJson('/currency/convert', [
                'amount' => 100,
                'from' => 'USD',
                'to' => 'IDR',
            ]);

        $response->assertStatus(503)
            ->assertJsonPath('status', 'unavailable')
            ->assertJsonPath('converted_amount', null);
    }

    public function test_currency_convert_validates_inputs(): void
    {
        $this->actingAs($this->customer)
            ->postJson('/currency/convert', [
                'amount' => -50,
                'from' => 'INVALID',
                'to' => '123',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['amount', 'from', 'to']);
    }
}
