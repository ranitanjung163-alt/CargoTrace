<?php

namespace App\Services;

use Carbon\Carbon;
use DateTimeZone;

class WorldClockService
{
    /**
     * Curated major global & logistics hub clocks highlighted at the top of the dashboard.
     */
    public function getFeaturedHubs(): array
    {
        return [
            ['country_code' => 'ID', 'city' => 'Jakarta (WIB)', 'timezone' => 'Asia/Jakarta'],
            ['country_code' => 'ID', 'city' => 'Makassar (WITA)', 'timezone' => 'Asia/Makassar'],
            ['country_code' => 'ID', 'city' => 'Jayapura (WIT)', 'timezone' => 'Asia/Jayapura'],
            ['country_code' => 'SG', 'city' => 'Singapore', 'timezone' => 'Asia/Singapore'],
            ['country_code' => 'MY', 'city' => 'Kuala Lumpur', 'timezone' => 'Asia/Kuala_Lumpur'],
            ['country_code' => 'JP', 'city' => 'Tokyo', 'timezone' => 'Asia/Tokyo'],
            ['country_code' => 'CN', 'city' => 'Shanghai', 'timezone' => 'Asia/Shanghai'],
            ['country_code' => 'KR', 'city' => 'Seoul', 'timezone' => 'Asia/Seoul'],
            ['country_code' => 'AE', 'city' => 'Dubai', 'timezone' => 'Asia/Dubai'],
            ['country_code' => 'SA', 'city' => 'Riyadh', 'timezone' => 'Asia/Riyadh'],
            ['country_code' => 'GB', 'city' => 'London', 'timezone' => 'Europe/London'],
            ['country_code' => 'NL', 'city' => 'Rotterdam / Amsterdam', 'timezone' => 'Europe/Amsterdam'],
            ['country_code' => 'DE', 'city' => 'Berlin / Hamburg', 'timezone' => 'Europe/Berlin'],
            ['country_code' => 'US', 'city' => 'New York', 'timezone' => 'America/New_York'],
            ['country_code' => 'US', 'city' => 'Los Angeles', 'timezone' => 'America/Los_Angeles'],
            ['country_code' => 'AU', 'city' => 'Sydney', 'timezone' => 'Australia/Sydney'],
        ];
    }

    /**
     * Build the full worldwide timezone directory covering all IANA timezones & 240+ countries.
     */
    public function getAllTimezones(?string $query = null, ?string $region = null): array
    {
        $nowUtc = Carbon::now('UTC');
        $countryNames = $this->getCountryNames();
        $identifiers = DateTimeZone::listIdentifiers(DateTimeZone::ALL);

        $search = $query !== null ? strtolower(trim($query)) : '';
        $regionFilter = $region !== null ? strtolower(trim($region)) : '';

        $zones = [];

        foreach ($identifiers as $tzId) {
            if ($tzId === 'UTC') {
                continue;
            }

            try {
                $tz = new DateTimeZone($tzId);
                $loc = $tz->getLocation();
                $countryCode = strtoupper((string) ($loc['country_code'] ?? ''));

                if ($countryCode === '' || $countryCode === '??') {
                    continue;
                }

                $parts = explode('/', $tzId, 2);
                $tzRegion = $parts[0] ?? 'Other';
                $cityRaw = $parts[1] ?? $tzId;
                $city = str_replace(['_', '/'], [' ', ' - '], $cityRaw);

                $normalizedRegion = $this->normalizeRegion($tzRegion);
                if ($regionFilter !== '' && $regionFilter !== 'all' && strtolower($normalizedRegion) !== $regionFilter) {
                    continue;
                }

                $countryName = $countryNames[$countryCode] ?? $countryCode;
                $flag = $this->countryCodeToFlag($countryCode);

                $localTime = $nowUtc->copy()->setTimezone($tzId);
                $offsetSeconds = $localTime->utcOffset() * 60;
                $offsetFormatted = $this->formatUtcOffset($localTime->utcOffset());

                if ($search !== '') {
                    $haystack = strtolower("{$countryName} {$countryCode} {$city} {$tzId} {$offsetFormatted} {$normalizedRegion}");
                    if (! str_contains($haystack, $search)) {
                        continue;
                    }
                }

                $zones[] = [
                    'timezone' => $tzId,
                    'region' => $normalizedRegion,
                    'country_code' => $countryCode,
                    'country_name' => $countryName,
                    'flag' => $flag,
                    'city' => $city,
                    'utc_offset' => $offsetFormatted,
                    'offset_minutes' => $localTime->utcOffset(),
                    'offset_seconds' => $offsetSeconds,
                    'local_time' => $localTime->format('H:i:s'),
                    'local_date' => $localTime->format('d M Y'),
                    'hour_24' => (int) $localTime->format('G'),
                ];
            } catch (\Throwable $e) {
                continue;
            }
        }

        usort($zones, function (array $a, array $b): int {
            $cmp = strcmp($a['country_name'], $b['country_name']);
            if ($cmp !== 0) {
                return $cmp;
            }

            return strcmp($a['city'], $b['city']);
        });

        return $zones;
    }

    /**
     * Build enriched featured hub clock list.
     */
    public function getFeaturedClocks(): array
    {
        $nowUtc = Carbon::now('UTC');
        $countryNames = $this->getCountryNames();
        $result = [];

        foreach ($this->getFeaturedHubs() as $hub) {
            $tzId = $hub['timezone'];
            $code = $hub['country_code'];
            $localTime = $nowUtc->copy()->setTimezone($tzId);

            $result[] = [
                'timezone' => $tzId,
                'country_code' => $code,
                'country_name' => $countryNames[$code] ?? $code,
                'flag' => $this->countryCodeToFlag($code),
                'city' => $hub['city'],
                'utc_offset' => $this->formatUtcOffset($localTime->utcOffset()),
                'local_time' => $localTime->format('H:i:s'),
                'local_date' => $localTime->format('d M Y'),
                'hour_24' => (int) $localTime->format('G'),
            ];
        }

        return $result;
    }

    /**
     * Convert a date/time string accurately between any two valid IANA timezones.
     */
    public function convertTime(string $datetime, string $fromTimezone, string $toTimezone): array
    {
        $source = Carbon::parse($datetime, $fromTimezone);
        $target = $source->copy()->setTimezone($toTimezone);

        $diffMinutes = $target->utcOffset() - $source->utcOffset();
        $diffHours = round($diffMinutes / 60, 2);

        $sourceDateOnly = $source->format('Y-m-d');
        $targetDateOnly = $target->format('Y-m-d');
        $dayDiff = Carbon::parse($sourceDateOnly)->diffInDays(Carbon::parse($targetDateOnly), false);

        return [
            'from_timezone' => $fromTimezone,
            'to_timezone' => $toTimezone,
            'source_formatted' => $source->format('d M Y, H:i:s'),
            'source_offset' => $this->formatUtcOffset($source->utcOffset()),
            'target_formatted' => $target->format('d M Y, H:i:s'),
            'target_time' => $target->format('H:i:s'),
            'target_date' => $target->format('D, d M Y'),
            'target_offset' => $this->formatUtcOffset($target->utcOffset()),
            'target_iso' => $target->toIso8601String(),
            'offset_diff_hours' => $diffHours,
            'day_diff' => (int) $dayDiff,
        ];
    }

    /**
     * Supported continent/region filter buckets.
     */
    public function getRegions(): array
    {
        return [
            'all' => 'All Regions',
            'Asia' => 'Asia',
            'Europe' => 'Europe',
            'Americas' => 'Americas',
            'Africa' => 'Africa',
            'Oceania' => 'Oceania & Pacific',
            'Other' => 'Atlantic & Indian',
        ];
    }

    protected function normalizeRegion(string $tzRegion): string
    {
        return match ($tzRegion) {
            'Asia' => 'Asia',
            'Europe' => 'Europe',
            'America' => 'Americas',
            'Africa' => 'Africa',
            'Australia', 'Pacific' => 'Oceania',
            default => 'Other',
        };
    }

    protected function formatUtcOffset(int $offsetMinutes): string
    {
        $sign = $offsetMinutes >= 0 ? '+' : '-';
        $abs = abs($offsetMinutes);
        $hours = str_pad((string) intdiv($abs, 60), 2, '0', STR_PAD_LEFT);
        $mins = str_pad((string) ($abs % 60), 2, '0', STR_PAD_LEFT);

        return "UTC{$sign}{$hours}:{$mins}";
    }

    /**
     * Convert 2-letter ISO 3166-1 alpha-2 country code into regional indicator flag emoji.
     */
    public function countryCodeToFlag(string $countryCode): string
    {
        $code = strtoupper(trim($countryCode));
        if (strlen($code) !== 2 || ! ctype_alpha($code)) {
            return '🌐';
        }

        $first = mb_chr(127397 + ord($code[0]), 'UTF-8');
        $second = mb_chr(127397 + ord($code[1]), 'UTF-8');

        return $first . $second;
    }

    /**
     * Complete ISO 3166-1 alpha-2 country name dictionary (240+ countries & territories).
     */
    public function getCountryNames(): array
    {
        return [
            'AD' => 'Andorra', 'AE' => 'United Arab Emirates', 'AF' => 'Afghanistan', 'AG' => 'Antigua and Barbuda',
            'AI' => 'Anguilla', 'AL' => 'Albania', 'AM' => 'Armenia', 'AO' => 'Angola', 'AQ' => 'Antarctica',
            'AR' => 'Argentina', 'AS' => 'American Samoa', 'AT' => 'Austria', 'AU' => 'Australia', 'AW' => 'Aruba',
            'AX' => 'Aland Islands', 'AZ' => 'Azerbaijan', 'BA' => 'Bosnia and Herzegovina', 'BB' => 'Barbados',
            'BD' => 'Bangladesh', 'BE' => 'Belgium', 'BF' => 'Burkina Faso', 'BG' => 'Bulgaria', 'BH' => 'Bahrain',
            'BI' => 'Burundi', 'BJ' => 'Benin', 'BL' => 'Saint Barthelemy', 'BM' => 'Bermuda', 'BN' => 'Brunei',
            'BO' => 'Bolivia', 'BQ' => 'Caribbean Netherlands', 'BR' => 'Brazil', 'BS' => 'Bahamas', 'BT' => 'Bhutan',
            'BV' => 'Bouvet Island', 'BW' => 'Botswana', 'BY' => 'Belarus', 'BZ' => 'Belize', 'CA' => 'Canada',
            'CC' => 'Cocos Islands', 'CD' => 'DR Congo', 'CF' => 'Central African Republic', 'CG' => 'Republic of the Congo',
            'CH' => 'Switzerland', 'CI' => 'Ivory Coast', 'CK' => 'Cook Islands', 'CL' => 'Chile', 'CM' => 'Cameroon',
            'CN' => 'China', 'CO' => 'Colombia', 'CR' => 'Costa Rica', 'CU' => 'Cuba', 'CV' => 'Cape Verde',
            'CW' => 'Curacao', 'CX' => 'Christmas Island', 'CY' => 'Cyprus', 'CZ' => 'Czech Republic',
            'DE' => 'Germany', 'DJ' => 'Djibouti', 'DK' => 'Denmark', 'DM' => 'Dominica', 'DO' => 'Dominican Republic',
            'DZ' => 'Algeria', 'EC' => 'Ecuador', 'EE' => 'Estonia', 'EG' => 'Egypt', 'EH' => 'Western Sahara',
            'ER' => 'Eritrea', 'ES' => 'Spain', 'ET' => 'Ethiopia', 'FI' => 'Finland', 'FJ' => 'Fiji',
            'FK' => 'Falkland Islands', 'FM' => 'Micronesia', 'FO' => 'Faroe Islands', 'FR' => 'France',
            'GA' => 'Gabon', 'GB' => 'United Kingdom', 'GD' => 'Grenada', 'GE' => 'Georgia', 'GF' => 'French Guiana',
            'GG' => 'Guernsey', 'GH' => 'Ghana', 'GI' => 'Gibraltar', 'GL' => 'Greenland', 'GM' => 'Gambia',
            'GN' => 'Guinea', 'GP' => 'Guadeloupe', 'GQ' => 'Equatorial Guinea', 'GR' => 'Greece',
            'GS' => 'South Georgia', 'GT' => 'Guatemala', 'GU' => 'Guam', 'GW' => 'Guinea-Bissau', 'GY' => 'Guyana',
            'HK' => 'Hong Kong', 'HM' => 'Heard Island', 'HN' => 'Honduras', 'HR' => 'Croatia', 'HT' => 'Haiti',
            'HU' => 'Hungary', 'ID' => 'Indonesia', 'IE' => 'Ireland', 'IL' => 'Israel', 'IM' => 'Isle of Man',
            'IN' => 'India', 'IO' => 'British Indian Ocean Territory', 'IQ' => 'Iraq', 'IR' => 'Iran', 'IS' => 'Iceland',
            'IT' => 'Italy', 'JE' => 'Jersey', 'JM' => 'Jamaica', 'JO' => 'Jordan', 'JP' => 'Japan',
            'KE' => 'Kenya', 'KG' => 'Kyrgyzstan', 'KH' => 'Cambodia', 'KI' => 'Kiribati', 'KM' => 'Comoros',
            'KN' => 'Saint Kitts and Nevis', 'KP' => 'North Korea', 'KR' => 'South Korea', 'KW' => 'Kuwait',
            'KY' => 'Cayman Islands', 'KZ' => 'Kazakhstan', 'LA' => 'Laos', 'LB' => 'Lebanon', 'LC' => 'Saint Lucia',
            'LI' => 'Liechtenstein', 'LK' => 'Sri Lanka', 'LR' => 'Liberia', 'LS' => 'Lesotho', 'LT' => 'Lithuania',
            'LU' => 'Luxembourg', 'LV' => 'Latvia', 'LY' => 'Libya', 'MA' => 'Morocco', 'MC' => 'Monaco',
            'MD' => 'Moldova', 'ME' => 'Montenegro', 'MF' => 'Saint Martin', 'MG' => 'Madagascar',
            'MH' => 'Marshall Islands', 'MK' => 'North Macedonia', 'ML' => 'Mali', 'MM' => 'Myanmar',
            'MN' => 'Mongolia', 'MO' => 'Macau', 'MP' => 'Northern Mariana Islands', 'MQ' => 'Martinique',
            'MR' => 'Mauritania', 'MS' => 'Montserrat', 'MT' => 'Malta', 'MU' => 'Mauritius', 'MV' => 'Maldives',
            'MW' => 'Malawi', 'MX' => 'Mexico', 'MY' => 'Malaysia', 'MZ' => 'Mozambique', 'NA' => 'Namibia',
            'NC' => 'New Caledonia', 'NE' => 'Niger', 'NF' => 'Norfolk Island', 'NG' => 'Nigeria', 'NI' => 'Nicaragua',
            'NL' => 'Netherlands', 'NO' => 'Norway', 'NP' => 'Nepal', 'NR' => 'Nauru', 'NU' => 'Niue',
            'NZ' => 'New Zealand', 'OM' => 'Oman', 'PA' => 'Panama', 'PE' => 'Peru', 'PF' => 'French Polynesia',
            'PG' => 'Papua New Guinea', 'PH' => 'Philippines', 'PK' => 'Pakistan', 'PL' => 'Poland',
            'PM' => 'Saint Pierre and Miquelon', 'PN' => 'Pitcairn Islands', 'PR' => 'Puerto Rico', 'PS' => 'Palestine',
            'PT' => 'Portugal', 'PW' => 'Palau', 'PY' => 'Paraguay', 'QA' => 'Qatar', 'RE' => 'Reunion',
            'RO' => 'Romania', 'RS' => 'Serbia', 'RU' => 'Russia', 'RW' => 'Rwanda', 'SA' => 'Saudi Arabia',
            'SB' => 'Solomon Islands', 'SC' => 'Seychelles', 'SD' => 'Sudan', 'SE' => 'Sweden', 'SG' => 'Singapore',
            'SH' => 'Saint Helena', 'SI' => 'Slovenia', 'SJ' => 'Svalbard and Jan Mayen', 'SK' => 'Slovakia',
            'SL' => 'Sierra Leone', 'SM' => 'San Marino', 'SN' => 'Senegal', 'SO' => 'Somalia', 'SR' => 'Suriname',
            'SS' => 'South Sudan', 'ST' => 'Sao Tome and Principe', 'SV' => 'El Salvador', 'SX' => 'Sint Maarten',
            'SY' => 'Syria', 'SZ' => 'Eswatini', 'TC' => 'Turks and Caicos Islands', 'TD' => 'Chad',
            'TF' => 'French Southern Territories', 'TG' => 'Togo', 'TH' => 'Thailand', 'TJ' => 'Tajikistan',
            'TK' => 'Tokelau', 'TL' => 'Timor-Leste', 'TM' => 'Turkmenistan', 'TN' => 'Tunisia', 'TO' => 'Tonga',
            'TR' => 'Turkey', 'TT' => 'Trinidad and Tobago', 'TV' => 'Tuvalu', 'TW' => 'Taiwan', 'TZ' => 'Tanzania',
            'UA' => 'Ukraine', 'UG' => 'Uganda', 'UM' => 'US Minor Outlying Islands', 'US' => 'United States',
            'UY' => 'Uruguay', 'UZ' => 'Uzbekistan', 'VA' => 'Vatican City', 'VC' => 'Saint Vincent and the Grenadines',
            'VE' => 'Venezuela', 'VG' => 'British Virgin Islands', 'VI' => 'US Virgin Islands', 'VN' => 'Vietnam',
            'VU' => 'Vanuatu', 'WF' => 'Wallis and Futuna', 'WS' => 'Samoa', 'YE' => 'Yemen', 'YT' => 'Mayotte',
            'ZA' => 'South Africa', 'ZM' => 'Zambia', 'ZW' => 'Zimbabwe',
        ];
    }
}
