<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CurrencyService
{
    /**
     * Curated major world & maritime logistics currencies with metadata.
     */
    public function getFeaturedCurrencies(): array
    {
        return [
            'USD' => ['name' => 'US Dollar', 'symbol' => '$', 'flag' => '🇺🇸'],
            'IDR' => ['name' => 'Indonesian Rupiah', 'symbol' => 'Rp', 'flag' => '🇮🇩'],
            'EUR' => ['name' => 'Euro', 'symbol' => '€', 'flag' => '🇪🇺'],
            'SGD' => ['name' => 'Singapore Dollar', 'symbol' => 'S$', 'flag' => '🇸🇬'],
            'JPY' => ['name' => 'Japanese Yen', 'symbol' => '¥', 'flag' => '🇯🇵'],
            'GBP' => ['name' => 'British Pound', 'symbol' => '£', 'flag' => '🇬🇧'],
            'CNY' => ['name' => 'Chinese Yuan', 'symbol' => '¥', 'flag' => '🇨🇳'],
            'AUD' => ['name' => 'Australian Dollar', 'symbol' => 'A$', 'flag' => '🇦🇺'],
            'MYR' => ['name' => 'Malaysian Ringgit', 'symbol' => 'RM', 'flag' => '🇲🇾'],
            'KRW' => ['name' => 'South Korean Won', 'symbol' => '₩', 'flag' => '🇰🇷'],
            'SAR' => ['name' => 'Saudi Riyal', 'symbol' => 'SAR', 'flag' => '🇸🇦'],
            'AED' => ['name' => 'UAE Dirham', 'symbol' => 'AED', 'flag' => '🇦🇪'],
            'THB' => ['name' => 'Thai Baht', 'symbol' => '฿', 'flag' => '🇹🇭'],
            'HKD' => ['name' => 'Hong Kong Dollar', 'symbol' => 'HK$', 'flag' => '🇭🇰'],
            'INR' => ['name' => 'Indian Rupee', 'symbol' => '₹', 'flag' => '🇮🇳'],
            'CAD' => ['name' => 'Canadian Dollar', 'symbol' => 'C$', 'flag' => '🇨🇦'],
            'CHF' => ['name' => 'Swiss Franc', 'symbol' => 'CHF', 'flag' => '🇨🇭'],
            'NZD' => ['name' => 'New Zealand Dollar', 'symbol' => 'NZ$', 'flag' => '🇳🇿'],
        ];
    }

    /**
     * Full dictionary of common ISO 4217 currency names for display enrichment.
     */
    public function getCurrencyNames(): array
    {
        return [
            'USD' => 'US Dollar',
            'IDR' => 'Indonesian Rupiah',
            'EUR' => 'Euro',
            'SGD' => 'Singapore Dollar',
            'JPY' => 'Japanese Yen',
            'GBP' => 'British Pound Sterling',
            'CNY' => 'Chinese Yuan Renminbi',
            'AUD' => 'Australian Dollar',
            'MYR' => 'Malaysian Ringgit',
            'KRW' => 'South Korean Won',
            'SAR' => 'Saudi Riyal',
            'AED' => 'United Arab Emirates Dirham',
            'THB' => 'Thai Baht',
            'HKD' => 'Hong Kong Dollar',
            'INR' => 'Indian Rupee',
            'CAD' => 'Canadian Dollar',
            'CHF' => 'Swiss Franc',
            'NZD' => 'New Zealand Dollar',
            'PHP' => 'Philippine Peso',
            'VND' => 'Vietnamese Dong',
            'TWD' => 'New Taiwan Dollar',
            'BRL' => 'Brazilian Real',
            'ZAR' => 'South African Rand',
            'MXN' => 'Mexican Peso',
            'TRY' => 'Turkish Lira',
            'SEK' => 'Swedish Krona',
            'NOK' => 'Norwegian Krone',
            'DKK' => 'Danish Krone',
            'PLN' => 'Polish Zloty',
            'RUB' => 'Russian Ruble',
            'QAR' => 'Qatari Riyal',
            'KWD' => 'Kuwaiti Dinar',
            'BHD' => 'Bahraini Dinar',
            'OMR' => 'Omani Rial',
            'EGP' => 'Egyptian Pound',
            'NGN' => 'Nigerian Naira',
            'KES' => 'Kenyan Shilling',
            'PKR' => 'Pakistani Rupee',
            'BDT' => 'Bangladeshi Taka',
            'LKR' => 'Sri Lankan Rupee',
            'BND' => 'Brunei Dollar',
            'KHR' => 'Cambodian Riel',
            'LAK' => 'Lao Kip',
            'MMK' => 'Myanmar Kyat',
        ];
    }

    /**
     * Fetch live or short-cached exchange rates for the given base currency.
     *
     * Supports force-refresh for on-demand real-time updates, secondary live API
     * fallback (Frankfurter), 7-day stale cache fallback when offline, and explicit
     * unavailable status when no live or cached data can be obtained.
     */
    public function getRates(string $base = 'USD', bool $forceRefresh = false): array
    {
        $base = strtoupper(trim($base)) ?: 'USD';
        if (! preg_match('/^[A-Z]{3}$/', $base)) {
            $base = 'USD';
        }

        $cacheKey = "currency_rates_{$base}";
        $lastKnownKey = "currency_last_known_{$base}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $cached = Cache::get($cacheKey);
        if (is_array($cached) && ($cached['status'] ?? '') === 'available') {
            return $cached;
        }

        $payload = $this->fetchFromPrimaryApi($base) ?? $this->fetchFromSecondaryApi($base);

        if ($payload !== null) {
            Cache::put($cacheKey, $payload, now()->addMinutes(10));
            Cache::put($lastKnownKey, $payload, now()->addDays(7));

            return $payload;
        }

        $lastKnown = Cache::get($lastKnownKey);
        if (is_array($lastKnown) && ! empty($lastKnown['rates'])) {
            $lastKnown['status'] = 'stale';
            $lastKnown['is_stale'] = true;
            $lastKnown['notice'] = 'Cached exchange rates (offline fallback) recorded at ' . ($lastKnown['updated_at'] ?? 'earlier') . '.';

            return $lastKnown;
        }

        return [
            'status' => 'unavailable',
            'base' => $base,
            'rates' => [],
            'source' => 'Unavailable',
            'updated_at' => now()->toIso8601String(),
            'is_stale' => false,
            'notice' => 'Live exchange rate service is currently unreachable. Please check internet connection and try refreshing.',
        ];
    }

    /**
     * Convert an amount from source currency to target currency using live rates.
     */
    public function convert(float $amount, string $from, string $to, bool $forceRefresh = false): array
    {
        $from = strtoupper(trim($from)) ?: 'USD';
        $to = strtoupper(trim($to)) ?: 'IDR';

        $ratesPayload = $this->getRates($from, $forceRefresh);
        $rates = $ratesPayload['rates'] ?? [];

        if (($ratesPayload['status'] ?? 'unavailable') === 'unavailable' || empty($rates)) {
            return [
                'status' => 'unavailable',
                'amount' => $amount,
                'from' => $from,
                'to' => $to,
                'rate' => null,
                'inverse_rate' => null,
                'converted_amount' => null,
                'source' => $ratesPayload['source'] ?? 'Unavailable',
                'updated_at' => $ratesPayload['updated_at'] ?? now()->toIso8601String(),
                'is_stale' => false,
                'notice' => $ratesPayload['notice'] ?? 'Exchange rates unavailable.',
                'rates' => [],
            ];
        }

        if ($from === $to) {
            $rate = 1.0;
        } elseif (isset($rates[$to]) && is_numeric($rates[$to]) && (float) $rates[$to] > 0) {
            $rate = (float) $rates[$to];
        } else {
            return [
                'status' => 'unavailable',
                'amount' => $amount,
                'from' => $from,
                'to' => $to,
                'rate' => null,
                'inverse_rate' => null,
                'converted_amount' => null,
                'source' => $ratesPayload['source'] ?? 'Live API',
                'updated_at' => $ratesPayload['updated_at'] ?? now()->toIso8601String(),
                'is_stale' => $ratesPayload['is_stale'] ?? false,
                'notice' => "Currency code '{$to}' is not supported by the current rate feed.",
                'rates' => $rates,
            ];
        }

        $convertedAmount = $amount * $rate;
        $inverseRate = $rate > 0 ? (1.0 / $rate) : null;

        return [
            'status' => $ratesPayload['status'],
            'amount' => $amount,
            'from' => $from,
            'to' => $to,
            'rate' => $rate,
            'inverse_rate' => $inverseRate,
            'converted_amount' => $convertedAmount,
            'source' => $ratesPayload['source'],
            'updated_at' => $ratesPayload['updated_at'],
            'is_stale' => $ratesPayload['is_stale'] ?? false,
            'notice' => $ratesPayload['notice'],
            'rates' => $rates,
        ];
    }

    /**
     * Primary free real-time API (ExchangeRate-API Open Access - 160+ world currencies).
     */
    protected function fetchFromPrimaryApi(string $base): ?array
    {
        try {
            $response = Http::timeout(5)->get("https://open.er-api.com/v6/latest/{$base}");

            if ($response->successful()) {
                $data = $response->json();
                if (
                    is_array($data)
                    && ($data['result'] ?? '') === 'success'
                    && isset($data['rates'])
                    && is_array($data['rates'])
                    && ! empty($data['rates'])
                ) {
                    $cleanRates = [];
                    foreach ($data['rates'] as $code => $val) {
                        if (is_string($code) && is_numeric($val)) {
                            $cleanRates[strtoupper($code)] = (float) $val;
                        }
                    }

                    if (! empty($cleanRates)) {
                        $cleanRates[$base] = 1.0;
                        ksort($cleanRates);

                        $updatedIso = now()->toIso8601String();
                        if (! empty($data['time_last_update_unix']) && is_numeric($data['time_last_update_unix'])) {
                            $updatedIso = gmdate('c', (int) $data['time_last_update_unix']);
                        }

                        return [
                            'status' => 'available',
                            'base' => $base,
                            'rates' => $cleanRates,
                            'source' => 'ExchangeRate-API (Real-Time)',
                            'updated_at' => $updatedIso,
                            'fetched_at' => now()->toIso8601String(),
                            'is_stale' => false,
                            'notice' => 'Live exchange rates loaded from ExchangeRate-API.',
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            Log::info('CurrencyService primary API unavailable: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Secondary free real-time API fallback (Frankfurter / European Central Bank).
     */
    protected function fetchFromSecondaryApi(string $base): ?array
    {
        try {
            $response = Http::timeout(5)->get('https://api.frankfurter.app/latest', [
                'from' => $base,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                if (
                    is_array($data)
                    && isset($data['rates'])
                    && is_array($data['rates'])
                    && ! empty($data['rates'])
                ) {
                    $cleanRates = [$base => 1.0];
                    foreach ($data['rates'] as $code => $val) {
                        if (is_string($code) && is_numeric($val)) {
                            $cleanRates[strtoupper($code)] = (float) $val;
                        }
                    }
                    ksort($cleanRates);

                    return [
                        'status' => 'available',
                        'base' => $base,
                        'rates' => $cleanRates,
                        'source' => 'Frankfurter ECB (Real-Time)',
                        'updated_at' => now()->toIso8601String(),
                        'fetched_at' => now()->toIso8601String(),
                        'is_stale' => false,
                        'notice' => 'Live exchange rates loaded from European Central Bank feed.',
                    ];
                }
            }
        } catch (\Throwable $e) {
            Log::info('CurrencyService secondary API unavailable: ' . $e->getMessage());
        }

        return null;
    }
}
