@extends('layouts.app', ['title' => 'Currency Exchange'])

@section('content')
@php
    $rates = $conversion['rates'] ?? [];
    $allCodes = array_keys($rates);
    if (empty($allCodes)) {
        $allCodes = array_keys($featuredCurrencies);
    }
    sort($allCodes);

    $status = $conversion['status'] ?? 'unavailable';
    $updatedAt = $conversion['updated_at'] ?? now()->toIso8601String();
    $source = $conversion['source'] ?? 'ExchangeRate-API';
@endphp

<div class="space-y-6">

    <!-- Header & Live Refresh Controls -->
    <div class="bg-white p-6 rounded-2xl border border-brand-border shadow-soft-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2.5 flex-wrap gap-y-1">
                <h2 class="text-xl font-extrabold text-brand-navy">Real-Time Currency Exchange</h2>
                <span id="fxStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $status === 'available' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($status === 'stale' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}">
                    <span id="fxStatusDot" class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $status === 'available' ? 'bg-emerald-500 animate-pulse' : ($status === 'stale' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                    <span id="fxStatusText">{{ $status === 'available' ? 'LIVE REAL-TIME' : ($status === 'stale' ? 'CACHED FALLBACK' : 'OFFLINE / UNAVAILABLE') }}</span>
                </span>
            </div>
            <p class="text-xs text-brand-secondary mt-1">
                Convert international freight values and check real-time foreign exchange rates across {{ count($allCodes) }} global currencies
            </p>
        </div>

        <div class="flex items-center gap-3 self-start sm:self-auto">
            <div class="text-right hidden sm:block">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Rate Source & Updated</span>
                <span class="block text-xs font-semibold text-brand-navy notranslate" translate="no">
                    <span id="fxSourceLabel">{{ $source }}</span> • <span id="fxUpdatedLabel" data-utc="{{ $updatedAt }}">{{ $updatedAt }}</span>
                </span>
            </div>
            <button type="button" id="refreshRatesBtn"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-primary-hover text-white text-xs font-bold rounded-xl shadow-soft-sm shadow-brand-primary/25 transition-all hover:scale-[1.02] disabled:opacity-60">
                <svg id="refreshIcon" class="w-4 h-4 mr-1.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Refresh Live Rates</span>
            </button>
        </div>
    </div>

    <!-- Main Currency Converter Card -->
    <div class="bg-white rounded-2xl border border-brand-border shadow-soft-sm overflow-hidden">
        <div class="p-6 border-b border-brand-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <h3 class="text-base font-extrabold text-brand-navy">Currency Converter</h3>
                <p class="text-xs text-brand-secondary">Enter an amount and choose currencies to convert instantaneously at live market rates</p>
            </div>
            <div class="flex items-center flex-wrap gap-1.5" translate="no">
                <span class="text-[11px] font-bold text-slate-400 mr-1">Quick Amount:</span>
                @foreach([1, 100, 1000, 10000, 100000] as $preset)
                    <button type="button" data-preset-amount="{{ $preset }}"
                            class="preset-btn px-2.5 py-1 rounded-lg text-[11px] font-mono font-bold bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-brand-primary border border-slate-200/80 transition-colors">
                        {{ number_format($preset) }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="p-6 space-y-6">
            <form id="currencyConverterForm" onsubmit="return false;" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
                <!-- Amount Input -->
                <div class="lg:col-span-3">
                    <label for="amountInput" class="block text-xs font-bold text-brand-navy mb-1.5">Amount</label>
                    <input type="number" id="amountInput" name="amount" value="{{ $amount }}" min="0" step="any"
                           class="w-full px-4 py-3 bg-brand-bg border border-brand-border rounded-xl text-sm font-mono font-extrabold text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white focus:ring-4 focus:ring-brand-primary/10 transition-all notranslate"
                           placeholder="0.00" translate="no">
                </div>

                <!-- From Currency -->
                <div class="lg:col-span-4">
                    <label for="fromSelect" class="block text-xs font-bold text-brand-navy mb-1.5">From Currency</label>
                    <select id="fromSelect" name="from" translate="no"
                            class="w-full px-4 py-3 bg-brand-bg border border-brand-border rounded-xl text-xs sm:text-sm font-bold text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white focus:ring-4 focus:ring-brand-primary/10 transition-all notranslate">
                        @foreach($featuredCurrencies as $code => $meta)
                            <option value="{{ $code }}" {{ $from === $code ? 'selected' : '' }}>
                                {{ $meta['flag'] }} {{ $code }} – {{ $meta['name'] }}
                            </option>
                        @endforeach
                        <option disabled>────────── All World Currencies ──────────</option>
                        @foreach($allCodes as $code)
                            @if(!isset($featuredCurrencies[$code]))
                                <option value="{{ $code }}" {{ $from === $code ? 'selected' : '' }}>
                                    {{ $code }}{{ isset($currencyNames[$code]) ? ' – ' . $currencyNames[$code] : '' }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>

                <!-- Swap Button -->
                <div class="lg:col-span-1 flex justify-center">
                    <button type="button" id="swapBtn" title="Swap Currencies"
                            class="w-full lg:w-11 h-11 rounded-xl bg-blue-50 hover:bg-brand-primary text-brand-primary hover:text-white border border-blue-200 flex items-center justify-center transition-all duration-200 shadow-xs hover:scale-105">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/>
                        </svg>
                    </button>
                </div>

                <!-- To Currency -->
                <div class="lg:col-span-4">
                    <label for="toSelect" class="block text-xs font-bold text-brand-navy mb-1.5">To Currency</label>
                    <select id="toSelect" name="to" translate="no"
                            class="w-full px-4 py-3 bg-brand-bg border border-brand-border rounded-xl text-xs sm:text-sm font-bold text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white focus:ring-4 focus:ring-brand-primary/10 transition-all notranslate">
                        @foreach($featuredCurrencies as $code => $meta)
                            <option value="{{ $code }}" {{ $to === $code ? 'selected' : '' }}>
                                {{ $meta['flag'] }} {{ $code }} – {{ $meta['name'] }}
                            </option>
                        @endforeach
                        <option disabled>────────── All World Currencies ──────────</option>
                        @foreach($allCodes as $code)
                            @if(!isset($featuredCurrencies[$code]))
                                <option value="{{ $code }}" {{ $to === $code ? 'selected' : '' }}>
                                    {{ $code }}{{ isset($currencyNames[$code]) ? ' – ' . $currencyNames[$code] : '' }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </form>

            <!-- Live Conversion Output Banner -->
            <div class="p-5 sm:p-6 rounded-2xl bg-gradient-to-br from-slate-50 via-blue-50/40 to-indigo-50/40 border border-blue-200/70 flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="space-y-1.5 notranslate" translate="no">
                    <p id="conversionSubtitle" class="text-xs sm:text-sm font-bold text-brand-secondary font-mono">
                        {{ number_format($amount, 2) }} {{ $from }} =
                    </p>
                    <div class="flex items-baseline flex-wrap gap-2">
                        <span id="convertedValueDisplay" class="text-2xl sm:text-4xl font-black text-brand-navy tracking-tight font-mono">
                            @if($conversion['converted_amount'] !== null)
                                {{ number_format($conversion['converted_amount'], 2) }}
                            @else
                                Unavailable
                            @endif
                        </span>
                        <span id="convertedCurrencyCode" class="text-base sm:text-xl font-extrabold text-brand-primary font-mono">
                            {{ $to }}
                        </span>
                    </div>
                </div>

                <div class="md:text-right space-y-1 border-t md:border-t-0 pt-3 md:pt-0 border-blue-200/60 notranslate" translate="no">
                    <p class="text-xs font-bold text-brand-navy font-mono" id="unitRateLine">
                        @if($conversion['rate'] !== null)
                            1 {{ $from }} = {{ number_format($conversion['rate'], 6) }} {{ $to }}
                        @else
                            Exchange rate unavailable
                        @endif
                    </p>
                    <p class="text-[11px] font-semibold text-slate-500 font-mono" id="inverseRateLine">
                        @if($conversion['inverse_rate'] !== null)
                            1 {{ $to }} = {{ number_format($conversion['inverse_rate'], 6) }} {{ $from }}
                        @endif
                    </p>
                    <p class="text-[10px] font-medium text-slate-400" id="mobileUpdatedLine">
                        Updated: <span class="fx-updated-mobile" data-utc="{{ $updatedAt }}">{{ $updatedAt }}</span>
                    </p>
                </div>
            </div>

            <div id="fxNoticeAlert" class="{{ ($conversion['status'] ?? 'available') === 'available' ? 'hidden' : '' }} px-4 py-3 rounded-xl text-xs font-semibold border {{ $status === 'stale' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
                <span id="fxNoticeText">{{ $conversion['notice'] ?? '' }}</span>
            </div>
        </div>
    </div>

    <!-- Major Trade Corridor Live Rates Grid -->
    <div class="bg-white rounded-2xl border border-brand-border shadow-soft-sm overflow-hidden">
        <div class="p-6 border-b border-brand-border flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <div class="flex items-center space-x-2">
                    <h3 class="text-base font-extrabold text-brand-navy">Major Logistics Currencies</h3>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 text-brand-primary border border-blue-200" translate="no">
                        Base: 1 <span id="featuredBaseLabel">{{ $from }}</span>
                    </span>
                </div>
                <p class="text-xs text-brand-secondary mt-0.5">Click any currency card to set it as your conversion target</p>
            </div>
        </div>

        <div id="featuredRatesGrid" class="p-6 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
            @foreach($featuredCurrencies as $code => $meta)
                @php
                    $r = $rates[$code] ?? ($code === $from ? 1.0 : null);
                    $calc = $r !== null ? $amount * $r : null;
                @endphp
                <button type="button" data-target-currency="{{ $code }}"
                        class="featured-card text-left p-4 rounded-xl border transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft-sm {{ $to === $code ? 'bg-blue-50/70 border-brand-primary ring-2 ring-brand-primary/15' : 'bg-slate-50/60 border-brand-border hover:border-blue-300 hover:bg-white' }}">
                    <div class="flex items-center justify-between mb-2" translate="no">
                        <div class="flex items-center space-x-2">
                            <span class="text-lg">{{ $meta['flag'] }}</span>
                            <span class="font-extrabold text-sm text-brand-navy font-mono">{{ $code }}</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-white border border-slate-200 text-slate-600">{{ $meta['symbol'] }}</span>
                    </div>
                    <p class="text-[11px] font-semibold text-slate-500 truncate">{{ $meta['name'] }}</p>
                    <div class="mt-2.5 pt-2 border-t border-slate-200/70 flex items-baseline justify-between" translate="no">
                        <span class="text-xs font-extrabold text-brand-navy font-mono card-converted-val">
                            {{ $calc !== null ? number_format($calc, 2) : 'N/A' }}
                        </span>
                        <span class="text-[10px] font-mono text-slate-400 card-unit-rate">
                            {{ $r !== null ? '1=' . number_format($r, $r >= 100 ? 2 : 4) : '-' }}
                        </span>
                    </div>
                </button>
            @endforeach
        </div>
    </div>

    <!-- Complete Global Exchange Rates Table -->
    <div class="bg-white rounded-2xl border border-brand-border shadow-soft-sm overflow-hidden">
        <div class="p-6 border-b border-brand-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h3 class="text-base font-extrabold text-brand-navy">All World Currency Rates</h3>
                <p class="text-xs text-brand-secondary mt-0.5">Live exchange rates relative to <span class="font-bold text-brand-navy" id="tableBaseLabel" translate="no">{{ $from }}</span></p>
            </div>
            <div class="relative w-full sm:w-72">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                </div>
                <input type="text" id="currencySearch" placeholder="Search code or currency name..."
                       class="w-full pl-10 pr-4 py-2 bg-brand-bg border border-brand-border rounded-xl text-xs font-medium text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white transition-all">
            </div>
        </div>

        <div class="overflow-x-auto max-h-[460px] overflow-y-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50/95 text-slate-500 border-b border-brand-border text-[11px] font-extrabold uppercase tracking-wider sticky top-0 z-10">
                    <tr>
                        <th class="py-3.5 px-6">Currency Code</th>
                        <th class="py-3.5 px-6">Currency Name</th>
                        <th class="py-3.5 px-6 text-right">Rate (1 <span id="thBaseCode" translate="no">{{ $from }}</span>)</th>
                        <th class="py-3.5 px-6 text-right">Converted (<span id="thAmountVal" translate="no">{{ number_format($amount, 2) }} {{ $from }}</span>)</th>
                        <th class="py-3.5 px-6 text-right">Action</th>
                    </tr>
                </thead>
                <tbody id="allRatesTableBody" class="divide-y divide-brand-border text-brand-navy font-medium">
                    @forelse($rates as $code => $rateVal)
                        @php
                            $cName = $featuredCurrencies[$code]['name'] ?? ($currencyNames[$code] ?? $code);
                            $cFlag = $featuredCurrencies[$code]['flag'] ?? '';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors rate-row" data-code="{{ $code }}" data-name="{{ strtolower($cName) }}">
                            <td class="py-3 px-6 font-mono font-extrabold text-brand-navy whitespace-nowrap" translate="no">
                                @if($cFlag)<span class="mr-1.5">{{ $cFlag }}</span>@endif{{ $code }}
                            </td>
                            <td class="py-3 px-6 text-slate-600">{{ $cName }}</td>
                            <td class="py-3 px-6 text-right font-mono font-bold text-slate-700 row-rate" translate="no">
                                {{ number_format($rateVal, $rateVal >= 100 ? 2 : 6) }}
                            </td>
                            <td class="py-3 px-6 text-right font-mono font-extrabold text-brand-primary row-converted" translate="no">
                                {{ number_format($amount * $rateVal, 2) }} {{ $code }}
                            </td>
                            <td class="py-3 px-6 text-right">
                                <button type="button" data-select-target="{{ $code }}"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-brand-bg hover:bg-blue-100 text-brand-primary transition-colors">
                                    Convert &rarr;
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center text-brand-secondary">Exchange rates currently unavailable. Click "Refresh Live Rates" to retry.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
    (function() {
        var state = {
            amount: @json((float) $amount),
            from: @json($from),
            to: @json($to),
            status: @json($status),
            source: @json($source),
            updatedAt: @json($updatedAt),
            notice: @json($conversion['notice'] ?? ''),
            rates: @json($rates),
            featured: @json($featuredCurrencies),
            names: @json($currencyNames)
        };

        var amountInput = document.getElementById('amountInput');
        var fromSelect = document.getElementById('fromSelect');
        var toSelect = document.getElementById('toSelect');
        var swapBtn = document.getElementById('swapBtn');
        var refreshBtn = document.getElementById('refreshRatesBtn');
        var refreshIcon = document.getElementById('refreshIcon');
        var searchInput = document.getElementById('currencySearch');

        function escapeHtml(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatNumber(val, decimals) {
            if (val === null || val === undefined || isNaN(val)) return 'N/A';
            return Number(val).toLocaleString('en-US', {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals
            });
        }

        function formatLocalTimestamp(raw) {
            if (!raw) return '-';
            var s = String(raw).trim();
            if (!/[Zz]$|[+-]\d{2}(?::?\d{2})?$/.test(s)) {
                s = s.replace(' ', 'T') + 'Z';
            }
            var date = new Date(s);
            if (isNaN(date.getTime())) return raw;

            try {
                var formatter = new Intl.DateTimeFormat('en-GB', {
                    day: '2-digit',
                    month: 'short',
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit',
                    hour12: false,
                    timeZoneName: 'short'
                });
                var parts = formatter.formatToParts(date);
                var map = {};
                parts.forEach(function(p) { map[p.type] = p.value; });
                return map.day + ' ' + map.month + ' ' + map.year + ', ' + map.hour + ':' + map.minute + ':' + map.second + (map.timeZoneName ? ' ' + map.timeZoneName : '');
            } catch (e) {
                return date.toLocaleString();
            }
        }

        function updateStatusUi() {
            var badge = document.getElementById('fxStatusBadge');
            var dot = document.getElementById('fxStatusDot');
            var text = document.getElementById('fxStatusText');
            var sourceLabel = document.getElementById('fxSourceLabel');
            var updatedLabel = document.getElementById('fxUpdatedLabel');
            var mobileUpdated = document.querySelector('.fx-updated-mobile');
            var noticeAlert = document.getElementById('fxNoticeAlert');
            var noticeText = document.getElementById('fxNoticeText');

            if (sourceLabel) sourceLabel.textContent = state.source || 'Live FX';
            var formattedTime = formatLocalTimestamp(state.updatedAt);
            if (updatedLabel) updatedLabel.textContent = formattedTime;
            if (mobileUpdated) mobileUpdated.textContent = formattedTime;

            if (state.status === 'available') {
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border bg-emerald-50 text-emerald-700 border-emerald-200';
                dot.className = 'w-1.5 h-1.5 rounded-full mr-1.5 bg-emerald-500 animate-pulse';
                text.textContent = 'LIVE REAL-TIME';
                noticeAlert.classList.add('hidden');
            } else if (state.status === 'stale') {
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border bg-amber-50 text-amber-700 border-amber-200';
                dot.className = 'w-1.5 h-1.5 rounded-full mr-1.5 bg-amber-500';
                text.textContent = 'CACHED FALLBACK';
                noticeAlert.className = 'px-4 py-3 rounded-xl text-xs font-semibold border bg-amber-50 text-amber-800 border-amber-200';
                noticeText.textContent = state.notice || 'Using cached rates.';
            } else {
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border bg-rose-50 text-rose-700 border-rose-200';
                dot.className = 'w-1.5 h-1.5 rounded-full mr-1.5 bg-rose-500';
                text.textContent = 'OFFLINE / UNAVAILABLE';
                noticeAlert.className = 'px-4 py-3 rounded-xl text-xs font-semibold border bg-rose-50 text-rose-800 border-rose-200';
                noticeText.textContent = state.notice || 'Exchange rates currently unavailable.';
            }
        }

        function renderAll() {
            var amount = parseFloat(amountInput.value);
            if (isNaN(amount) || amount < 0) {
                amount = 0;
            }
            state.amount = amount;

            var rawRate = state.from === state.to ? 1.0 : state.rates[state.to];
            var rate = Number(rawRate);
            var hasRate = rawRate !== null && rawRate !== undefined && !isNaN(rate) && rate > 0;
            var converted = hasRate ? amount * rate : null;
            var inverse = hasRate ? (1.0 / rate) : null;

            document.getElementById('conversionSubtitle').textContent = formatNumber(amount, 2) + ' ' + state.from + ' =';
            document.getElementById('convertedValueDisplay').textContent = hasRate ? formatNumber(converted, 2) : 'Unavailable';
            document.getElementById('convertedCurrencyCode').textContent = state.to;
            document.getElementById('unitRateLine').textContent = hasRate
                ? '1 ' + state.from + ' = ' + formatNumber(rate, rate >= 100 ? 2 : 6) + ' ' + state.to
                : 'Exchange rate unavailable';
            document.getElementById('inverseRateLine').textContent = inverse
                ? '1 ' + state.to + ' = ' + formatNumber(inverse, inverse >= 100 ? 2 : 6) + ' ' + state.from
                : '';

            document.getElementById('featuredBaseLabel').textContent = state.from;
            document.getElementById('tableBaseLabel').textContent = state.from;
            document.getElementById('thBaseCode').textContent = state.from;
            document.getElementById('thAmountVal').textContent = formatNumber(amount, 2) + ' ' + state.from;

            // Update featured cards
            document.querySelectorAll('.featured-card').forEach(function(card) {
                var code = card.getAttribute('data-target-currency');
                var rawCardRate = code === state.from ? 1.0 : state.rates[code];
                var r = Number(rawCardRate);
                var hasCardRate = rawCardRate !== null && rawCardRate !== undefined && !isNaN(r);

                card.querySelector('.card-converted-val').textContent = hasCardRate ? formatNumber(amount * r, 2) : 'N/A';
                card.querySelector('.card-unit-rate').textContent = hasCardRate ? '1=' + formatNumber(r, r >= 100 ? 2 : 4) : '-';

                if (code === state.to) {
                    card.className = 'featured-card text-left p-4 rounded-xl border transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft-sm bg-blue-50/70 border-brand-primary ring-2 ring-brand-primary/15';
                } else {
                    card.className = 'featured-card text-left p-4 rounded-xl border transition-all duration-200 hover:-translate-y-0.5 hover:shadow-soft-sm bg-slate-50/60 border-brand-border hover:border-blue-300 hover:bg-white';
                }
            });

            // Rebuild full table body if rates exist
            rebuildRatesTable(amount);
            updateStatusUi();
        }

        function rebuildRatesTable(amount) {
            var tbody = document.getElementById('allRatesTableBody');
            var codes = Object.keys(state.rates || {}).sort();
            var query = (searchInput.value || '').trim().toLowerCase();

            if (!codes.length) {
                tbody.innerHTML = '<tr><td colspan="5" class="py-10 text-center text-brand-secondary">Exchange rates currently unavailable. Click "Refresh Live Rates" to retry.</td></tr>';
                return;
            }

            var html = '';
            codes.forEach(function(code) {
                var rateVal = state.rates[code];
                var meta = state.featured[code] || null;
                var name = meta ? meta.name : (state.names[code] || code);
                var flag = meta ? meta.flag : '';

                if (query && code.toLowerCase().indexOf(query) === -1 && name.toLowerCase().indexOf(query) === -1) {
                    return;
                }

                var isTarget = code === state.to;
                var safeCode = escapeHtml(code);
                var safeName = escapeHtml(name);
                var safeFlag = escapeHtml(flag);
                html += '<tr class="hover:bg-slate-50/70 transition-colors rate-row ' + (isTarget ? 'bg-blue-50/50' : '') + '">' +
                    '<td class="py-3 px-6 font-mono font-extrabold text-brand-navy whitespace-nowrap notranslate" translate="no">' +
                        (safeFlag ? '<span class="mr-1.5">' + safeFlag + '</span>' : '') + safeCode +
                    '</td>' +
                    '<td class="py-3 px-6 text-slate-600">' + safeName + '</td>' +
                    '<td class="py-3 px-6 text-right font-mono font-bold text-slate-700 notranslate" translate="no">' +
                        formatNumber(rateVal, rateVal >= 100 ? 2 : 6) +
                    '</td>' +
                    '<td class="py-3 px-6 text-right font-mono font-extrabold text-brand-primary notranslate" translate="no">' +
                        formatNumber(amount * rateVal, 2) + ' ' + safeCode +
                    '</td>' +
                    '<td class="py-3 px-6 text-right">' +
                        '<button type="button" data-select-target="' + safeCode + '" class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-brand-bg hover:bg-blue-100 text-brand-primary transition-colors">' +
                            'Convert &rarr;' +
                        '</button>' +
                    '</td>' +
                '</tr>';
            });

            if (!html) {
                html = '<tr><td colspan="5" class="py-8 text-center text-brand-secondary">No currency matching "' + query.replace(/</g, '&lt;') + '".</td></tr>';
            }

            tbody.innerHTML = html;
        }

        function fetchBaseRates(base, forceRefresh) {
            refreshBtn.disabled = true;
            refreshIcon.classList.add('animate-spin');

            var url = '{{ route("currency.rates", [], false) }}?base=' + encodeURIComponent(base) + (forceRefresh ? '&refresh=1' : '');

            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data && data.rates) {
                    state.rates = data.rates;
                    state.status = data.status || 'available';
                    state.source = data.source || 'Live FX';
                    state.updatedAt = data.updated_at || new Date().toISOString();
                    state.notice = data.notice || '';
                }
                renderAll();
            })
            .catch(function() {
                state.status = 'unavailable';
                state.notice = 'Unable to reach currency rate endpoint. Please try again.';
                updateStatusUi();
            })
            .finally(function() {
                refreshBtn.disabled = false;
                refreshIcon.classList.remove('animate-spin');
            });
        }

        // Event Listeners
        amountInput.addEventListener('input', renderAll);
        amountInput.addEventListener('change', renderAll);

        fromSelect.addEventListener('change', function() {
            state.from = fromSelect.value;
            fetchBaseRates(state.from, false);
        });

        toSelect.addEventListener('change', function() {
            state.to = toSelect.value;
            renderAll();
        });

        swapBtn.addEventListener('click', function() {
            var oldFrom = state.from;
            var oldTo = state.to;
            state.from = oldTo;
            state.to = oldFrom;
            fromSelect.value = state.from;
            toSelect.value = state.to;
            fetchBaseRates(state.from, false);
        });

        refreshBtn.addEventListener('click', function() {
            fetchBaseRates(state.from, true);
        });

        document.querySelectorAll('.preset-btn').forEach(function(btn) {
            btn.addEventListener('click', function() {
                amountInput.value = btn.getAttribute('data-preset-amount');
                renderAll();
            });
        });

        document.getElementById('featuredRatesGrid').addEventListener('click', function(e) {
            var card = e.target.closest('.featured-card');
            if (!card) return;
            var target = card.getAttribute('data-target-currency');
            if (target) {
                state.to = target;
                toSelect.value = target;
                renderAll();
            }
        });

        document.getElementById('allRatesTableBody').addEventListener('click', function(e) {
            var btn = e.target.closest('[data-select-target]');
            if (!btn) return;
            var target = btn.getAttribute('data-select-target');
            if (target) {
                state.to = target;
                toSelect.value = target;
                renderAll();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });

        searchInput.addEventListener('input', function() {
            rebuildRatesTable(state.amount);
        });

        // Initial local timestamp formatting & render
        updateStatusUi();
    })();
</script>
@endsection
