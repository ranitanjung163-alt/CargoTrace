@extends('layouts.app', ['title' => 'World News'])

@section('content')
@php
    $status = $news['status'] ?? 'unavailable';
    $articles = $news['articles'] ?? [];
    $updatedAt = $news['updated_at'] ?? now()->toIso8601String();
    $categoryLabel = $news['category_label'] ?? 'Top World News';
@endphp

<div class="space-y-6">

    <!-- Header & Live Feed Status -->
    <div class="bg-white p-6 rounded-2xl border border-brand-border shadow-soft-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-2.5 flex-wrap gap-y-1">
                <h2 class="text-xl font-extrabold text-brand-navy">Real-Time Global News</h2>
                <span id="newsStatusBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $status === 'available' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($status === 'stale' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200') }}">
                    <span id="newsStatusDot" class="w-1.5 h-1.5 rounded-full mr-1.5 {{ $status === 'available' ? 'bg-emerald-500 animate-pulse' : ($status === 'stale' ? 'bg-amber-500' : 'bg-rose-500') }}"></span>
                    <span id="newsStatusText">{{ $status === 'available' ? 'LIVE REAL-TIME' : ($status === 'stale' ? 'CACHED FALLBACK' : 'OFFLINE / UNAVAILABLE') }}</span>
                </span>
            </div>
            <p class="text-xs text-brand-secondary mt-1">
                Live international headlines, trade intelligence, and worldwide updates curated in real time
            </p>
        </div>

        <div class="flex items-center gap-3 self-start sm:self-auto">
            <div class="text-right hidden sm:block">
                <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Feed Synced</span>
                <span class="block text-xs font-semibold text-brand-navy notranslate" translate="no">
                    <span id="newsUpdatedLabel">{{ $updatedAt }}</span>
                </span>
            </div>
            <button type="button" id="refreshNewsBtn"
                    class="inline-flex items-center px-4 py-2.5 bg-brand-primary hover:bg-brand-primary-hover text-white text-xs font-bold rounded-xl shadow-soft-sm shadow-brand-primary/25 transition-all hover:scale-[1.02] disabled:opacity-60">
                <svg id="newsRefreshIcon" class="w-4 h-4 mr-1.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                </svg>
                <span>Refresh Live News</span>
            </button>
        </div>
    </div>

    <!-- Category Tabs & Global Search -->
    <div class="bg-white p-5 rounded-2xl border border-brand-border shadow-soft-sm space-y-4">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <!-- Category Pills -->
            <div class="flex items-center flex-wrap gap-2" id="newsCategoryTabs">
                @foreach($categories as $key => $label)
                    <button type="button" data-category="{{ $key }}"
                            class="news-cat-btn px-3.5 py-2 rounded-xl text-xs font-bold border transition-all {{ ($activeCategory === $key && empty($search)) ? 'bg-brand-primary text-white border-brand-primary shadow-soft-sm' : 'bg-brand-bg text-brand-navy border-brand-border hover:border-blue-300 hover:bg-white' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>

            <!-- Live Search Form -->
            <form id="newsSearchForm" class="flex items-center gap-2 w-full lg:w-auto">
                <div class="relative flex-1 lg:w-72">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                    </div>
                    <input type="text" id="newsSearchInput" value="{{ $search }}" placeholder="Search worldwide news topics..."
                           class="w-full pl-10 pr-4 py-2 bg-brand-bg border border-brand-border rounded-xl text-xs font-medium text-brand-navy focus:outline-none focus:border-brand-primary focus:bg-white transition-all">
                </div>
                <button type="submit" class="px-4 py-2 bg-brand-navy hover:bg-slate-800 text-white text-xs font-bold rounded-xl transition-colors">
                    Search
                </button>
                <button type="button" id="clearSearchBtn" class="{{ empty($search) ? 'hidden' : '' }} px-3 py-2 bg-brand-bg hover:bg-slate-200/70 border border-brand-border text-xs font-bold text-brand-secondary rounded-xl transition-colors">
                    Clear
                </button>
            </form>
        </div>

        <div class="flex items-center justify-between text-[11px] text-slate-500 pt-2 border-t border-slate-100">
            <span>
                Showing <strong id="newsCountLabel" class="text-brand-navy notranslate" translate="no">{{ count($articles) }}</strong> live articles in <strong id="newsCategoryHeading" class="text-brand-primary">{{ $categoryLabel }}</strong>
            </span>
            <span class="hidden sm:inline">Click any headline card to open the full original report</span>
        </div>
    </div>

    <!-- Notice / Offline Alert -->
    <div id="newsNoticeAlert" class="{{ $status === 'available' ? 'hidden' : '' }} px-4 py-3 rounded-xl text-xs font-semibold border {{ $status === 'stale' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-rose-50 text-rose-800 border-rose-200' }}">
        <span id="newsNoticeText">{{ $news['notice'] ?? '' }}</span>
    </div>

    <!-- Articles Container (Rendered initially from server & dynamically updated on JS interactions) -->
    <div id="newsArticlesContainer">
        @if(!empty($articles))
            @php $lead = $articles[0]; @endphp
            <!-- Lead Breaking Story -->
            <a href="{{ $lead['url'] }}" target="_blank" rel="noopener noreferrer"
               class="group block bg-white rounded-2xl border border-brand-border shadow-soft-sm hover:shadow-soft-lg transition-all duration-300 overflow-hidden mb-6">
                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <div class="lg:col-span-5 bg-gradient-to-br from-blue-600 via-indigo-600 to-slate-900 relative min-h-[220px] flex items-center justify-center overflow-hidden">
                        @if(!empty($lead['image']))
                            <img src="{{ $lead['image'] }}" alt="{{ $lead['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy"
                                 onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.classList.remove('hidden');">
                        @endif
                        <div class="{{ !empty($lead['image']) ? 'hidden' : '' }} p-8 text-center text-white/90">
                            <svg class="w-14 h-14 mx-auto mb-2 opacity-80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            <span class="text-xs font-bold uppercase tracking-widest opacity-75 notranslate" translate="no">{{ $lead['source'] }}</span>
                        </div>
                        <span class="absolute top-4 left-4 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-rose-600 text-white shadow-sm">
                            Top Headline
                        </span>
                    </div>
                    <div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between space-y-4">
                        <div class="space-y-3">
                            <div class="flex items-center flex-wrap gap-2 text-[11px]">
                                <span class="px-2.5 py-0.5 rounded-md font-extrabold bg-blue-50 text-brand-primary border border-blue-200 notranslate" translate="no">
                                    {{ $lead['source'] }}
                                </span>
                                <span class="text-slate-400 font-mono font-semibold news-pub-time notranslate" translate="no" data-utc="{{ $lead['published_at'] }}">
                                    {{ $lead['published_at'] }}
                                </span>
                            </div>
                            <h3 class="text-lg sm:text-2xl font-extrabold text-brand-navy group-hover:text-brand-primary transition-colors leading-snug">
                                {{ $lead['title'] }}
                            </h3>
                            @if(!empty($lead['description']))
                                <p class="text-xs sm:text-sm text-brand-secondary leading-relaxed">
                                    {{ $lead['description'] }}
                                </p>
                            @endif
                        </div>
                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-brand-primary">
                            <span>Read Full Story</span>
                            <span class="group-hover:translate-x-1 transition-transform">&rarr;</span>
                        </div>
                    </div>
                </div>
            </a>

            <!-- Remaining Articles Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach(array_slice($articles, 1) as $item)
                    <a href="{{ $item['url'] }}" target="_blank" rel="noopener noreferrer"
                       class="group bg-white rounded-2xl border border-brand-border shadow-soft-sm hover:shadow-soft-lg hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden">
                        <div>
                            @php $grad = ['from-blue-600 to-sky-500', 'from-indigo-600 to-purple-500', 'from-emerald-600 to-teal-500', 'from-amber-600 to-orange-500'][$loop->index % 4]; @endphp
                            <div class="h-44 bg-gradient-to-br {{ $grad }} relative overflow-hidden flex items-center justify-center">
                                @if(!empty($item['image']))
                                    <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy"
                                         onerror="this.style.display='none'; if(this.nextElementSibling) this.nextElementSibling.classList.remove('hidden');">
                                @endif
                                <div class="{{ !empty($item['image']) ? 'hidden' : '' }} p-4 text-center text-white/90 flex flex-col items-center justify-center">
                                    <svg class="w-10 h-10 mb-1.5 opacity-80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                                    </svg>
                                    <span class="text-[11px] font-extrabold uppercase tracking-wider opacity-85 notranslate" translate="no">{{ $item['source'] }}</span>
                                </div>
                            </div>
                            <div class="p-5 space-y-2.5">
                                <div class="flex items-center justify-between gap-2 text-[10px]">
                                    <span class="px-2 py-0.5 rounded-md font-extrabold bg-slate-100 text-slate-700 border border-slate-200 truncate max-w-[140px] notranslate" translate="no">
                                        {{ $item['source'] }}
                                    </span>
                                    <span class="text-slate-400 font-mono font-bold whitespace-nowrap news-pub-time notranslate" translate="no" data-utc="{{ $item['published_at'] }}">
                                        {{ $item['published_at'] }}
                                    </span>
                                </div>
                                <h4 class="text-sm font-extrabold text-brand-navy group-hover:text-brand-primary transition-colors leading-snug line-clamp-3">
                                    {{ $item['title'] }}
                                </h4>
                                @if(!empty($item['description']))
                                    <p class="text-xs text-brand-secondary leading-relaxed line-clamp-3">
                                        {{ $item['description'] }}
                                    </p>
                                @endif
                            </div>
                        </div>
                        <div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[11px] font-bold text-brand-primary">
                            <span>Open Source Article</span>
                            <span class="group-hover:translate-x-1 transition-transform">&nearr;</span>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="bg-white rounded-2xl border border-brand-border p-12 text-center space-y-3 shadow-soft-sm">
                <p class="text-sm font-bold text-brand-navy">No worldwide news articles available right now.</p>
                <p class="text-xs text-brand-secondary">Please try another search topic or click "Refresh Live News".</p>
            </div>
        @endif
    </div>

</div>

<script>
    (function() {
        var state = {
            category: @json($activeCategory),
            search: @json($search),
            status: @json($status),
            updatedAt: @json($updatedAt),
            notice: @json($news['notice'] ?? ''),
            categoryLabel: @json($categoryLabel),
            articles: @json($articles)
        };

        var refreshBtn = document.getElementById('refreshNewsBtn');
        var refreshIcon = document.getElementById('newsRefreshIcon');
        var searchForm = document.getElementById('newsSearchForm');
        var searchInput = document.getElementById('newsSearchInput');
        var clearSearchBtn = document.getElementById('clearSearchBtn');
        var container = document.getElementById('newsArticlesContainer');

        function escapeHtml(str) {
            return String(str || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function safeUrl(url) {
            var u = String(url || '').trim();
            if (/^https?:\/\//i.test(u)) return u;
            return '#';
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
                    hour12: false,
                    timeZoneName: 'short'
                });
                var parts = formatter.formatToParts(date);
                var map = {};
                parts.forEach(function(p) { map[p.type] = p.value; });
                return map.day + ' ' + map.month + ' ' + map.year + ', ' + map.hour + ':' + map.minute + (map.timeZoneName ? ' ' + map.timeZoneName : '');
            } catch (e) {
                return date.toLocaleString();
            }
        }

        function formatRelativeTime(raw) {
            var date = new Date(raw);
            if (isNaN(date.getTime())) return formatLocalTimestamp(raw);

            var diffSec = Math.floor((Date.now() - date.getTime()) / 1000);
            if (diffSec < 60 && diffSec >= 0) return 'Just now';
            var diffMin = Math.floor(diffSec / 60);
            if (diffMin < 60 && diffMin >= 0) return diffMin + 'm ago';
            var diffHrs = Math.floor(diffMin / 60);
            if (diffHrs < 24 && diffHrs >= 0) return diffHrs + 'h ago';
            return formatLocalTimestamp(raw);
        }

        function updateHeaderAndMeta() {
            var badge = document.getElementById('newsStatusBadge');
            var dot = document.getElementById('newsStatusDot');
            var text = document.getElementById('newsStatusText');
            var updatedLabel = document.getElementById('newsUpdatedLabel');
            var noticeAlert = document.getElementById('newsNoticeAlert');
            var noticeText = document.getElementById('newsNoticeText');

            if (updatedLabel) updatedLabel.textContent = formatLocalTimestamp(state.updatedAt);

            document.getElementById('newsCountLabel').textContent = state.articles.length;
            document.getElementById('newsCategoryHeading').textContent = state.categoryLabel || 'Top World News';

            if (state.search) {
                clearSearchBtn.classList.remove('hidden');
            } else {
                clearSearchBtn.classList.add('hidden');
            }

            document.querySelectorAll('.news-cat-btn').forEach(function(btn) {
                var cat = btn.getAttribute('data-category');
                var active = cat === state.category && !state.search;
                btn.className = active
                    ? 'news-cat-btn px-3.5 py-2 rounded-xl text-xs font-bold border transition-all bg-brand-primary text-white border-brand-primary shadow-soft-sm'
                    : 'news-cat-btn px-3.5 py-2 rounded-xl text-xs font-bold border transition-all bg-brand-bg text-brand-navy border-brand-border hover:border-blue-300 hover:bg-white';
            });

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
                noticeText.textContent = state.notice || 'Showing cached global news.';
            } else {
                badge.className = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border bg-rose-50 text-rose-700 border-rose-200';
                dot.className = 'w-1.5 h-1.5 rounded-full mr-1.5 bg-rose-500';
                text.textContent = 'OFFLINE / UNAVAILABLE';
                noticeAlert.className = 'px-4 py-3 rounded-xl text-xs font-semibold border bg-rose-50 text-rose-800 border-rose-200';
                noticeText.textContent = state.notice || 'News feeds unavailable.';
            }
        }

        function renderArticles() {
            if (!state.articles || !state.articles.length) {
                container.innerHTML = '<div class="bg-white rounded-2xl border border-brand-border p-12 text-center space-y-3 shadow-soft-sm">' +
                    '<p class="text-sm font-bold text-brand-navy">No worldwide news articles found.</p>' +
                    '<p class="text-xs text-brand-secondary">Try switching categories or searching another keyword.</p>' +
                    '</div>';
                updateHeaderAndMeta();
                return;
            }

            var accents = ['from-blue-600 to-sky-500', 'from-indigo-600 to-purple-500', 'from-emerald-600 to-teal-500', 'from-amber-600 to-orange-500'];
            var lead = state.articles[0];
            var leadUrl = safeUrl(lead.url);
            var leadTitle = escapeHtml(lead.title);
            var leadSource = escapeHtml(lead.source);
            var leadDesc = escapeHtml(lead.description);
            var leadTime = escapeHtml(formatRelativeTime(lead.published_at) + ' • ' + formatLocalTimestamp(lead.published_at));

            var leadMedia = (lead.image
                ? '<img src="' + escapeHtml(safeUrl(lead.image)) + '" alt="' + leadTitle + '" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" onerror="this.style.display=\'none\'; if(this.nextElementSibling) this.nextElementSibling.classList.remove(\'hidden\');">'
                : '') +
                '<div class="' + (lead.image ? 'hidden ' : '') + 'p-8 text-center text-white/90">' +
                    '<svg class="w-14 h-14 mx-auto mb-2 opacity-80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>' +
                    '<span class="text-xs font-bold uppercase tracking-widest opacity-75 notranslate" translate="no">' + leadSource + '</span>' +
                '</div>';

            var html = '<a href="' + escapeHtml(leadUrl) + '" target="_blank" rel="noopener noreferrer" class="group block bg-white rounded-2xl border border-brand-border shadow-soft-sm hover:shadow-soft-lg transition-all duration-300 overflow-hidden mb-6">' +
                '<div class="grid grid-cols-1 lg:grid-cols-12">' +
                    '<div class="lg:col-span-5 bg-gradient-to-br from-blue-600 via-indigo-600 to-slate-900 relative min-h-[220px] flex items-center justify-center overflow-hidden">' +
                        leadMedia +
                        '<span class="absolute top-4 left-4 px-2.5 py-1 rounded-lg text-[10px] font-black uppercase tracking-wider bg-rose-600 text-white shadow-sm">Top Headline</span>' +
                    '</div>' +
                    '<div class="lg:col-span-7 p-6 sm:p-8 flex flex-col justify-between space-y-4">' +
                        '<div class="space-y-3">' +
                            '<div class="flex items-center flex-wrap gap-2 text-[11px]">' +
                                '<span class="px-2.5 py-0.5 rounded-md font-extrabold bg-blue-50 text-brand-primary border border-blue-200 notranslate" translate="no">' + leadSource + '</span>' +
                                '<span class="text-slate-400 font-mono font-semibold notranslate" translate="no">' + leadTime + '</span>' +
                            '</div>' +
                            '<h3 class="text-lg sm:text-2xl font-extrabold text-brand-navy group-hover:text-brand-primary transition-colors leading-snug">' + leadTitle + '</h3>' +
                            (leadDesc ? '<p class="text-xs sm:text-sm text-brand-secondary leading-relaxed">' + leadDesc + '</p>' : '') +
                        '</div>' +
                        '<div class="pt-4 border-t border-slate-100 flex items-center justify-between text-xs font-bold text-brand-primary">' +
                            '<span>Read Full Story</span>' +
                            '<span class="group-hover:translate-x-1 transition-transform">&rarr;</span>' +
                        '</div>' +
                    '</div>' +
                '</div>' +
            '</a>';

            html += '<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">';
            state.articles.slice(1).forEach(function(item, idx) {
                var itemUrl = escapeHtml(safeUrl(item.url));
                var itemTitle = escapeHtml(item.title);
                var itemSource = escapeHtml(item.source);
                var itemDesc = escapeHtml(item.description);
                var itemTime = escapeHtml(formatRelativeTime(item.published_at));

                var mediaHtml = '<div class="h-44 bg-gradient-to-br ' + accents[idx % accents.length] + ' relative overflow-hidden flex items-center justify-center">' +
                    (item.image
                        ? '<img src="' + escapeHtml(safeUrl(item.image)) + '" alt="' + itemTitle + '" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" loading="lazy" onerror="this.style.display=\'none\'; if(this.nextElementSibling) this.nextElementSibling.classList.remove(\'hidden\');">'
                        : '') +
                    '<div class="' + (item.image ? 'hidden ' : '') + 'p-4 text-center text-white/90 flex flex-col items-center justify-center">' +
                        '<svg class="w-10 h-10 mb-1.5 opacity-80" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>' +
                        '<span class="text-[11px] font-extrabold uppercase tracking-wider opacity-85 notranslate" translate="no">' + itemSource + '</span>' +
                    '</div>' +
                '</div>';

                html += '<a href="' + itemUrl + '" target="_blank" rel="noopener noreferrer" class="group bg-white rounded-2xl border border-brand-border shadow-soft-sm hover:shadow-soft-lg hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden">' +
                    '<div>' +
                        mediaHtml +
                        '<div class="p-5 space-y-2.5">' +
                            '<div class="flex items-center justify-between gap-2 text-[10px]">' +
                                '<span class="px-2 py-0.5 rounded-md font-extrabold bg-slate-100 text-slate-700 border border-slate-200 truncate max-w-[140px] notranslate" translate="no">' + itemSource + '</span>' +
                                '<span class="text-slate-400 font-mono font-bold whitespace-nowrap notranslate" translate="no" title="' + escapeHtml(formatLocalTimestamp(item.published_at)) + '">' + itemTime + '</span>' +
                            '</div>' +
                            '<h4 class="text-sm font-extrabold text-brand-navy group-hover:text-brand-primary transition-colors leading-snug line-clamp-3">' + itemTitle + '</h4>' +
                            (itemDesc ? '<p class="text-xs text-brand-secondary leading-relaxed line-clamp-3">' + itemDesc + '</p>' : '') +
                        '</div>' +
                    '</div>' +
                    '<div class="px-5 py-3.5 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between text-[11px] font-bold text-brand-primary">' +
                        '<span>Open Source Article</span>' +
                        '<span class="group-hover:translate-x-1 transition-transform">&nearr;</span>' +
                    '</div>' +
                '</a>';
            });
            html += '</div>';

            container.innerHTML = html;
            updateHeaderAndMeta();
        }

        function formatInitialPublishTimes() {
            document.querySelectorAll('.news-pub-time').forEach(function(el) {
                var raw = el.getAttribute('data-utc');
                if (raw) {
                    el.textContent = formatRelativeTime(raw);
                    el.setAttribute('title', formatLocalTimestamp(raw));
                }
            });
            updateHeaderAndMeta();
        }

        function fetchLiveNews(category, search, forceRefresh) {
            refreshBtn.disabled = true;
            refreshIcon.classList.add('animate-spin');

            var params = new URLSearchParams();
            params.set('category', category || 'world');
            if (search) params.set('q', search);
            if (forceRefresh) params.set('refresh', '1');

            fetch('{{ route("news.feed", [], false) }}?' + params.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (data) {
                    state.category = data.category || category;
                    state.search = data.query || '';
                    state.categoryLabel = data.category_label || state.categoryLabel;
                    state.status = data.status || 'available';
                    state.updatedAt = data.updated_at || new Date().toISOString();
                    state.notice = data.notice || '';
                    state.articles = Array.isArray(data.articles) ? data.articles : [];
                }
                renderArticles();
            })
            .catch(function() {
                state.status = 'unavailable';
                state.notice = 'Unable to reach global news endpoint. Please try again.';
                updateHeaderAndMeta();
            })
            .finally(function() {
                refreshBtn.disabled = false;
                refreshIcon.classList.remove('animate-spin');
            });
        }

        document.getElementById('newsCategoryTabs').addEventListener('click', function(e) {
            var btn = e.target.closest('.news-cat-btn');
            if (!btn) return;
            var cat = btn.getAttribute('data-category');
            searchInput.value = '';
            fetchLiveNews(cat, '', false);
        });

        searchForm.addEventListener('submit', function(e) {
            e.preventDefault();
            fetchLiveNews(state.category, searchInput.value.trim(), false);
        });

        clearSearchBtn.addEventListener('click', function() {
            searchInput.value = '';
            fetchLiveNews(state.category, '', false);
        });

        refreshBtn.addEventListener('click', function() {
            fetchLiveNews(state.category, searchInput.value.trim(), true);
        });

        formatInitialPublishTimes();
    })();
</script>
@endsection
