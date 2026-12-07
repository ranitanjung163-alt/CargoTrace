@extends('layouts.app', ['title' => 'World Clock'])

@section('content')
<div class="space-y-6">

    <!-- Header Banner: Live Local Time & UTC Reference -->
    <div class="bg-white p-6 rounded-2xl border border-brand-border shadow-soft-sm flex flex-col lg:flex-row lg:items-center justify-between gap-5">
        <div>
            <div class="flex items-center space-x-2.5 flex-wrap gap-y-1">
                <h2 class="text-xl font-extrabold text-brand-navy">World Clock &amp; Global Timezones</h2>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    <span class="w-1.5 h-1.5 rounded-full mr-1.5 bg-emerald-500 animate-pulse"></span>
                    LIVE SYNC
                </span>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-brand-primary border border-blue-200 notranslate" translate="no">
                    {{ $countryCount }} Countries • {{ count($zones) }} Timezones
                </span>
            </div>
            <p class="text-xs text-brand-secondary mt-1">
                Check real-time local clocks across every country worldwide and convert global logistics schedules accurately
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <div class="px-4 py-2.5 rounded-xl bg-slate-50 border border-brand-border notranslate" translate="no">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Your Local Time</span>
                <span id="heroLocalClock" class="text-lg font-black text-brand-navy font-mono">--:--:--</span>
                <span id="heroLocalDate" class="block text-[11px] font-semibold text-brand-secondary font-mono">--</span>
            </div>

            <div class="px-4 py-2.5 rounded-xl bg-blue-50/60 border border-blue-200 notranslate" translate="no">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-brand-primary">Universal Time (UTC)</span>
                <span id="heroUtcClock" class="text-lg font-black text-brand-navy font-mono">--:--:--</span>
                <span id="heroUtcDate" class="block text-[11px] font-semibold text-brand-primary font-mono">--</span>
            </div>
        </div>
    </div>

    <!-- Country Timezone Converter Tool -->
    <div id="timezoneConverterCard" class="bg-white rounded-2xl border border-brand-border shadow-soft-sm overflow-hidden transition-all duration-300">
        <div class="p-6 border-b border-brand-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-brand-navy">Global Timezone Converter</h3>
                <p class="text-xs text-brand-secondary">Compare and convert exact arrival or meeting times between any two countries worldwide</p>
            </div>
            <button type="button" id="setNowBtn"
                    class="self-start sm:self-auto px-3 py-1.5 rounded-xl text-xs font-bold bg-brand-bg hover:bg-blue-50 text-brand-primary border border-brand-border hover:border-blue-200 transition-colors">
                Reset to Current Time
            </button>
        </div>

        <div class="p-6 space-y-5">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                <div class="lg:col-span-3">
                    <label for="convDatetime" class="block text-xs font-bold text-brand-navy mb-1.5">Date &amp; Time</label>
                    <input type="datetime-local" id="convDatetime"
                           class="w-full px-3.5 py-2.5 bg-brand-bg border border-brand-border rounded-xl text-xs font-mono font-bold text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white transition-all notranslate"
                           translate="no">
                </div>

                <div class="lg:col-span-4">
                    <label for="convFromTz" class="block text-xs font-bold text-brand-navy mb-1.5">From Country / Timezone</label>
                    <select id="convFromTz" translate="no"
                            class="w-full px-3.5 py-2.5 bg-brand-bg border border-brand-border rounded-xl text-xs font-bold text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white transition-all notranslate">
                        @foreach($zones as $z)
                            <option value="{{ $z['timezone'] }}" {{ $z['timezone'] === 'Asia/Jakarta' ? 'selected' : '' }}>
                                {{ $z['flag'] }} {{ $z['country_name'] }} – {{ $z['city'] }} ({{ $z['utc_offset'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-1 flex justify-center">
                    <button type="button" id="swapTzBtn" title="Swap Timezones"
                            class="w-full lg:w-10 h-10 rounded-xl bg-blue-50 hover:bg-brand-primary text-brand-primary hover:text-white border border-blue-200 flex items-center justify-center transition-all shadow-xs hover:scale-105">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </button>
                </div>

                <div class="lg:col-span-4">
                    <label for="convToTz" class="block text-xs font-bold text-brand-navy mb-1.5">To Country / Timezone</label>
                    <select id="convToTz" translate="no"
                            class="w-full px-3.5 py-2.5 bg-brand-bg border border-brand-border rounded-xl text-xs font-bold text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white transition-all notranslate">
                        @foreach($zones as $z)
                            <option value="{{ $z['timezone'] }}" {{ $z['timezone'] === 'Europe/London' ? 'selected' : '' }}>
                                {{ $z['flag'] }} {{ $z['country_name'] }} – {{ $z['city'] }} ({{ $z['utc_offset'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <!-- Converted Result Banner -->
            <div class="p-5 rounded-2xl bg-gradient-to-br from-slate-50 via-blue-50/40 to-indigo-50/40 border border-blue-200/70 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1 notranslate" translate="no">
                    <p id="convSourceSummary" class="text-xs font-bold text-brand-secondary font-mono">--</p>
                    <div class="flex items-baseline flex-wrap gap-2.5">
                        <span id="convTargetTime" class="text-2xl sm:text-3xl font-black text-brand-navy font-mono">--:--:--</span>
                        <span id="convTargetDate" class="text-sm font-extrabold text-brand-primary font-mono">--</span>
                    </div>
                </div>
                <div class="md:text-right space-y-1 border-t md:border-t-0 pt-3 md:pt-0 border-blue-200/60 notranslate" translate="no">
                    <span id="convDiffBadge" class="inline-block px-2.5 py-1 rounded-lg text-[11px] font-extrabold bg-white text-brand-navy border border-blue-200 shadow-xs">
                        --
                    </span>
                    <p id="convTargetZoneLabel" class="text-[11px] font-semibold text-slate-500 font-mono">Europe/London</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Major International Hubs Live Clocks Grid -->
    <div class="bg-white rounded-2xl border border-brand-border shadow-soft-sm overflow-hidden">
        <div class="p-6 border-b border-brand-border">
            <h3 class="text-base font-extrabold text-brand-navy">Major Global Hub Clocks</h3>
            <p class="text-xs text-brand-secondary mt-0.5">Live ticking clocks across primary international logistics gateways (click any hub to set it as converter target)</p>
        </div>

        <div id="featuredClocksGrid" class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($featured as $hub)
                <button type="button" data-tz="{{ $hub['timezone'] }}"
                        class="hub-clock-card text-left p-4 rounded-xl border border-brand-border bg-slate-50/60 hover:bg-white hover:border-blue-300 hover:shadow-soft-sm transition-all duration-200">
                    <div class="flex items-center justify-between mb-2" translate="no">
                        <div class="flex items-center space-x-2 min-w-0">
                            <span class="text-lg shrink-0">{{ $hub['flag'] }}</span>
                            <span class="font-extrabold text-xs text-brand-navy truncate">{{ $hub['country_name'] }}</span>
                        </div>
                        <span class="hub-day-badge text-[10px] font-bold px-2 py-0.5 rounded-full border notranslate" translate="no">
                            {{ ($hub['hour_24'] >= 6 && $hub['hour_24'] < 18) ? '☀️ Day' : '🌙 Night' }}
                        </span>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-500 truncate">{{ $hub['city'] }}</p>
                    <div class="mt-3 pt-2.5 border-t border-slate-200/70 flex items-baseline justify-between notranslate" translate="no">
                        <span class="hub-time text-lg font-black text-brand-navy font-mono" data-clock-tz="{{ $hub['timezone'] }}">{{ $hub['local_time'] }}</span>
                        <span class="text-[10px] font-mono font-bold text-brand-primary">{{ $hub['utc_offset'] }}</span>
                    </div>
                    <span class="hub-date block text-[10px] font-mono text-slate-400 mt-0.5 notranslate" translate="no" data-date-tz="{{ $hub['timezone'] }}">{{ $hub['local_date'] }}</span>
                </button>
            @endforeach
        </div>
    </div>

    <!-- All Countries & Timezones Directory -->
    <div class="bg-white rounded-2xl border border-brand-border shadow-soft-sm overflow-hidden">
        <div class="p-6 border-b border-brand-border space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-extrabold text-brand-navy">All Countries &amp; Worldwide Timezones</h3>
                    <p class="text-xs text-brand-secondary mt-0.5">
                        Showing <strong id="zoneCountLabel" class="text-brand-navy notranslate" translate="no">{{ count($zones) }}</strong> global timezones across all continents
                    </p>
                </div>

                <div class="relative w-full sm:w-80">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" id="zoneSearchInput" value="{{ $search }}" placeholder="Search country, city, or UTC offset..."
                           class="w-full pl-10 pr-4 py-2 bg-brand-bg border border-brand-border rounded-xl text-xs font-medium text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white transition-all">
                </div>
            </div>

            <!-- Region Filter Pills -->
            <div class="flex items-center flex-wrap gap-2" id="regionTabs">
                @foreach($regions as $rKey => $rLabel)
                    @php $filterVal = $rKey === 'Oceania' ? 'Oceania' : $rKey; @endphp
                    <button type="button" data-region="{{ $filterVal }}"
                            class="region-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold border transition-all {{ $activeRegion === $filterVal ? 'bg-brand-primary text-white border-brand-primary shadow-soft-sm' : 'bg-brand-bg text-brand-navy border-brand-border hover:border-blue-300 hover:bg-white' }}">
                        {{ $rLabel }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="overflow-x-auto max-h-[520px] overflow-y-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/95 text-slate-500 border-b border-brand-border text-[11px] font-extrabold uppercase tracking-wider sticky top-0 z-10">
                    <tr>
                        <th class="py-3.5 px-6">Country</th>
                        <th class="py-3.5 px-6">City / Timezone ID</th>
                        <th class="py-3.5 px-6">Live Local Time</th>
                        <th class="py-3.5 px-6">Date</th>
                        <th class="py-3.5 px-6">UTC Offset</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="worldClockTableBody" class="divide-y divide-brand-border text-brand-navy font-medium">
                    @foreach($zones as $z)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-6 font-bold whitespace-nowrap">
                                <span class="mr-1.5 notranslate" translate="no">{{ $z['flag'] }}</span>
                                <span>{{ $z['country_name'] }}</span>
                                <span class="ml-1 text-[10px] font-mono text-slate-400 notranslate" translate="no">({{ $z['country_code'] }})</span>
                            </td>
                            <td class="py-3 px-6">
                                <span class="font-semibold text-brand-navy block">{{ $z['city'] }}</span>
                                <span class="text-[10px] font-mono text-slate-400 notranslate" translate="no">{{ $z['timezone'] }}</span>
                            </td>
                            <td class="py-3 px-6 font-mono font-black text-sm text-brand-navy whitespace-nowrap notranslate" translate="no">
                                <span class="live-tz-time" data-clock-tz="{{ $z['timezone'] }}">{{ $z['local_time'] }}</span>
                            </td>
                            <td class="py-3 px-6 font-mono text-slate-600 whitespace-nowrap notranslate" translate="no">
                                <span class="live-tz-date" data-date-tz="{{ $z['timezone'] }}">{{ $z['local_date'] }}</span>
                            </td>
                            <td class="py-3 px-6 whitespace-nowrap notranslate" translate="no">
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-blue-50 text-brand-primary border border-blue-200">
                                    {{ $z['utc_offset'] }}
                                </span>
                            </td>
                            <td class="py-3 px-6 text-right whitespace-nowrap">
                                <button type="button" data-use-tz="{{ $z['timezone'] }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-brand-bg hover:bg-blue-100 text-brand-primary transition-colors">
                                    Convert &rarr;
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    (function() {
        var allZones = @json($zones);
        var activeRegion = @json($activeRegion);
        var searchQuery = @json($search);
        var csrfToken = document.querySelector('meta[name="csrf-token"]')
            ? document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            : '';

        var heroLocalClock = document.getElementById('heroLocalClock');
        var heroLocalDate = document.getElementById('heroLocalDate');
        var heroUtcClock = document.getElementById('heroUtcClock');
        var heroUtcDate = document.getElementById('heroUtcDate');
        var searchInput = document.getElementById('zoneSearchInput');
        var tableBody = document.getElementById('worldClockTableBody');
        var zoneCountLabel = document.getElementById('zoneCountLabel');

        var convDatetime = document.getElementById('convDatetime');
        var convFromTz = document.getElementById('convFromTz');
        var convToTz = document.getElementById('convToTz');
        var swapTzBtn = document.getElementById('swapTzBtn');
        var setNowBtn = document.getElementById('setNowBtn');
        var converterCard = document.getElementById('timezoneConverterCard');

        function scrollToConverter() {
            if (!converterCard) return;
            converterCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
            converterCard.classList.add('ring-2', 'ring-brand-primary');
            setTimeout(function() {
                converterCard.classList.remove('ring-2', 'ring-brand-primary');
            }, 1400);
        }

        var timeFormatters = {};
        var dateFormatters = {};
        var hourFormatters = {};

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatInTz(date, tz, type) {
            try {
                if (type === 'time') {
                    if (!timeFormatters[tz]) {
                        timeFormatters[tz] = new Intl.DateTimeFormat('en-GB', {
                            timeZone: tz,
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                            hour12: false
                        });
                    }
                    return timeFormatters[tz].format(date);
                }
                if (type === 'date') {
                    if (!dateFormatters[tz]) {
                        dateFormatters[tz] = new Intl.DateTimeFormat('en-GB', {
                            timeZone: tz,
                            day: '2-digit',
                            month: 'short',
                            year: 'numeric'
                        });
                    }
                    return dateFormatters[tz].format(date);
                }
                if (type === 'hour') {
                    if (!hourFormatters[tz]) {
                        hourFormatters[tz] = new Intl.DateTimeFormat('en-GB', {
                            timeZone: tz,
                            hour: '2-digit',
                            hour12: false
                        });
                    }
                    return parseInt(hourFormatters[tz].format(date), 10);
                }
            } catch (e) {
                return '--';
            }
            return '--';
        }

        function tickAllClocks() {
            var now = new Date();

            // Hero Local & UTC Clocks
            try {
                var localTimeFmt = new Intl.DateTimeFormat('en-GB', {
                    hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
                });
                var localDateFmt = new Intl.DateTimeFormat('en-GB', {
                    weekday: 'short', day: '2-digit', month: 'short', year: 'numeric', timeZoneName: 'short'
                });
                heroLocalClock.textContent = localTimeFmt.format(now);
                heroLocalDate.textContent = localDateFmt.format(now);
            } catch (e) {
                heroLocalClock.textContent = now.toTimeString().slice(0, 8);
                heroLocalDate.textContent = now.toDateString();
            }

            heroUtcClock.textContent = formatInTz(now, 'UTC', 'time');
            heroUtcDate.textContent = formatInTz(now, 'UTC', 'date') + ' (UTC)';

            // Featured hub clocks & visible table clocks
            document.querySelectorAll('[data-clock-tz]').forEach(function(el) {
                var tz = el.getAttribute('data-clock-tz');
                if (!tz) return;
                el.textContent = formatInTz(now, tz, 'time');

                var card = el.closest('.hub-clock-card');
                if (card) {
                    var badge = card.querySelector('.hub-day-badge');
                    var hour = formatInTz(now, tz, 'hour');
                    if (badge && !isNaN(hour)) {
                        var isDay = hour >= 6 && hour < 18;
                        badge.textContent = isDay ? '☀️ Day' : '🌙 Night';
                        badge.className = 'hub-day-badge text-[10px] font-bold px-2 py-0.5 rounded-full border notranslate ' +
                            (isDay ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-800 text-slate-100 border-slate-700');
                    }
                }
            });

            document.querySelectorAll('[data-date-tz]').forEach(function(el) {
                var tz = el.getAttribute('data-date-tz');
                if (tz) el.textContent = formatInTz(now, tz, 'date');
            });
        }

        function renderFilteredTable() {
            var q = (searchInput.value || '').trim().toLowerCase();
            var filtered = allZones.filter(function(z) {
                if (activeRegion && activeRegion !== 'all' && z.region.toLowerCase() !== activeRegion.toLowerCase()) {
                    return false;
                }
                if (q) {
                    var hay = (z.country_name + ' ' + z.country_code + ' ' + z.city + ' ' + z.timezone + ' ' + z.utc_offset + ' ' + z.region).toLowerCase();
                    if (hay.indexOf(q) === -1) return false;
                }
                return true;
            });

            zoneCountLabel.textContent = filtered.length;

            if (!filtered.length) {
                tableBody.innerHTML = '<tr><td colspan="6" class="py-10 text-center text-brand-secondary">No country or timezone matching "' + escapeHtml(q) + '".</td></tr>';
                return;
            }

            var now = new Date();
            var html = '';

            filtered.forEach(function(z) {
                var tz = escapeHtml(z.timezone);
                var liveTime = formatInTz(now, z.timezone, 'time');
                var liveDate = formatInTz(now, z.timezone, 'date');

                html += '<tr class="hover:bg-slate-50/70 transition-colors">' +
                    '<td class="py-3 px-6 font-bold whitespace-nowrap">' +
                        '<span class="mr-1.5 notranslate" translate="no">' + escapeHtml(z.flag) + '</span>' +
                        '<span>' + escapeHtml(z.country_name) + '</span> ' +
                        '<span class="ml-1 text-[10px] font-mono text-slate-400 notranslate" translate="no">(' + escapeHtml(z.country_code) + ')</span>' +
                    '</td>' +
                    '<td class="py-3 px-6">' +
                        '<span class="font-semibold text-brand-navy block">' + escapeHtml(z.city) + '</span>' +
                        '<span class="text-[10px] font-mono text-slate-400 notranslate" translate="no">' + tz + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-6 font-mono font-black text-sm text-brand-navy whitespace-nowrap notranslate" translate="no">' +
                        '<span class="live-tz-time" data-clock-tz="' + tz + '">' + escapeHtml(liveTime) + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-6 font-mono text-slate-600 whitespace-nowrap notranslate" translate="no">' +
                        '<span class="live-tz-date" data-date-tz="' + tz + '">' + escapeHtml(liveDate) + '</span>' +
                    '</td>' +
                    '<td class="py-3 px-6 whitespace-nowrap notranslate" translate="no">' +
                        '<span class="px-2 py-0.5 rounded-md text-[10px] font-mono font-bold bg-blue-50 text-brand-primary border border-blue-200">' +
                            escapeHtml(z.utc_offset) +
                        '</span>' +
                    '</td>' +
                    '<td class="py-3 px-6 text-right whitespace-nowrap">' +
                        '<button type="button" data-use-tz="' + tz + '" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-brand-bg hover:bg-blue-100 text-brand-primary transition-colors">' +
                            'Convert &rarr;' +
                        '</button>' +
                    '</td>' +
                '</tr>';
            });

            tableBody.innerHTML = html;
        }

        function setConverterToNow() {
            var now = new Date();
            var pad = function(n) { return String(n).padStart(2, '0'); };
            convDatetime.value = now.getFullYear() + '-' + pad(now.getMonth() + 1) + '-' + pad(now.getDate()) +
                'T' + pad(now.getHours()) + ':' + pad(now.getMinutes());
        }

        function runConversion() {
            var dt = convDatetime.value;
            var fromTz = convFromTz.value;
            var toTz = convToTz.value;
            if (!dt || !fromTz || !toTz) return;

            fetch('{{ route("world_clock.convert", [], false) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    datetime: dt,
                    from_timezone: fromTz,
                    to_timezone: toTz
                })
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (!data || !data.target_time) return;

                document.getElementById('convSourceSummary').textContent =
                    data.source_formatted + ' (' + data.from_timezone + ', ' + data.source_offset + ') =';
                document.getElementById('convTargetTime').textContent = data.target_time;
                document.getElementById('convTargetDate').textContent = data.target_date;
                document.getElementById('convTargetZoneLabel').textContent =
                    data.to_timezone + ' (' + data.target_offset + ')';

                var diff = data.offset_diff_hours;
                var diffText = diff === 0
                    ? 'Same Time'
                    : (diff > 0 ? '+' + diff + 'h ahead' : diff + 'h behind');
                if (data.day_diff === 1) diffText += ' • Next Day (+1d)';
                if (data.day_diff === -1) diffText += ' • Previous Day (-1d)';

                document.getElementById('convDiffBadge').textContent = diffText;
            })
            .catch(function() {});
        }

        // Event Listeners
        searchInput.addEventListener('input', renderFilteredTable);

        document.getElementById('regionTabs').addEventListener('click', function(e) {
            var btn = e.target.closest('.region-tab-btn');
            if (!btn) return;
            activeRegion = btn.getAttribute('data-region') || 'all';

            document.querySelectorAll('.region-tab-btn').forEach(function(b) {
                var isAct = b.getAttribute('data-region') === activeRegion;
                b.className = isAct
                    ? 'region-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold border transition-all bg-brand-primary text-white border-brand-primary shadow-soft-sm'
                    : 'region-tab-btn px-3 py-1.5 rounded-xl text-xs font-bold border transition-all bg-brand-bg text-brand-navy border-brand-border hover:border-blue-300 hover:bg-white';
            });

            renderFilteredTable();
        });

        document.getElementById('featuredClocksGrid').addEventListener('click', function(e) {
            var card = e.target.closest('.hub-clock-card');
            if (!card) return;
            var tz = card.getAttribute('data-tz');
            if (tz) {
                convToTz.value = tz;
                runConversion();
                scrollToConverter();
            }
        });

        tableBody.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-use-tz]');
            if (!btn) return;
            var tz = btn.getAttribute('data-use-tz');
            if (tz) {
                convToTz.value = tz;
                runConversion();
                scrollToConverter();
            }
        });

        convDatetime.addEventListener('change', runConversion);
        convFromTz.addEventListener('change', runConversion);
        convToTz.addEventListener('change', runConversion);

        swapTzBtn.addEventListener('click', function() {
            var tmp = convFromTz.value;
            convFromTz.value = convToTz.value;
            convToTz.value = tmp;
            runConversion();
        });

        setNowBtn.addEventListener('click', function() {
            setConverterToNow();
            runConversion();
        });

        // Initialize clocks & converter
        setConverterToNow();
        tickAllClocks();
        runConversion();
        setInterval(tickAllClocks, 1000);
    })();
</script>
@endsection
