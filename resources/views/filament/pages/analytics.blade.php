@php
    use App\Enums\PaymentMethod;
    use App\Support\Locale;

    $money = fn ($value) => number_format((float) $value, 0).' '.Locale::currencySymbol();
    $localizedName = fn ($ar, $en) => Locale::current() === 'en' && filled($en) ? $en : $ar;

    $rangeLabel = $activeRange->from && $activeRange->to
        ? $activeRange->from->format('Y-m-d').' → '.$activeRange->to->format('Y-m-d')
        : __('naqsha.admin.analytics.all_time');

    $seriesCount = count($series);
    $chartW = 860;
    $chartH = 260;
    $padL = 44;
    $padR = 18;
    $padT = 20;
    $padB = 34;
    $plotW = $chartW - $padL - $padR;
    $plotH = $chartH - $padT - $padB;

    $maxMetric = max(
        1,
        ...array_map(fn ($p) => max($p['views'], $p['visitors'], $p['clicks']), $series ?: [['views' => 1, 'visitors' => 0, 'clicks' => 0]])
    );
    $yMax = (int) (ceil($maxMetric / 5) * 5);
    $yMax = max(5, $yMax);

    $buildPoints = function (string $field) use ($series, $seriesCount, $padL, $padT, $plotW, $plotH, $yMax): array {
        $pts = [];
        foreach ($series as $idx => $row) {
            $x = $seriesCount > 1
                ? $padL + ($idx / ($seriesCount - 1)) * $plotW
                : $padL + $plotW / 2;
            $y = $padT + $plotH - (($row[$field] / $yMax) * $plotH);
            $pts[] = [round($x, 1), round($y, 1)];
        }

        return $pts;
    };

    $linePath = function (array $pts): string {
        if ($pts === []) {
            return '';
        }

        return 'M '.implode(' L ', array_map(fn ($p) => $p[0].','.$p[1], $pts));
    };

    $areaPath = function (array $pts) use ($padT, $plotH): string {
        if ($pts === []) {
            return '';
        }
        $baseY = round($padT + $plotH, 1);
        $first = $pts[0];
        $last = $pts[count($pts) - 1];

        return 'M '.$first[0].','.$baseY.' L '.implode(' L ', array_map(fn ($p) => $p[0].','.$p[1], $pts)).' L '.$last[0].','.$baseY.' Z';
    };

    $viewsPts = $buildPoints('views');
    $visitorsPts = $buildPoints('visitors');
    $clicksPts = $buildPoints('clicks');

    // Donut geometry for New vs Returning Visitors
    $donutR = 56;
    $donutC = 2 * M_PI * $donutR;
    $returningLen = round($donutC * ($traffic['returning_rate'] / 100), 2);
    $newLen = round($donutC - $returningLen, 2);
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Top Luxury Control Bar: Range Pills + Custom From/To + Refresh --}}
        <div class="rounded-2xl border border-stone-200/80 bg-white p-4 shadow-sm dark:border-white/10 dark:bg-gray-900">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-1.5 rounded-xl bg-stone-100/90 p-1.5 dark:bg-white/5">
                    @foreach ($rangeOptions as $value => $label)
                        <button
                            type="button"
                            wire:click="setRange('{{ $value }}')"
                            @class([
                                'rounded-lg px-3.5 py-2 text-xs font-semibold transition-all cursor-pointer',
                                'bg-stone-900 text-amber-300 shadow-sm dark:bg-amber-500 dark:text-stone-950' => $range === $value,
                                'text-stone-600 hover:bg-white hover:text-stone-900 dark:text-gray-300 dark:hover:bg-white/10 dark:hover:text-white' => $range !== $value,
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-2 rounded-lg border border-amber-200/80 bg-amber-50/70 px-3 py-1.5 text-xs font-semibold text-amber-900 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300" dir="ltr">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        <span>{{ $rangeLabel }}</span>
                    </span>

                    <button
                        type="button"
                        wire:click="refreshAnalytics"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-stone-200 bg-white px-3 py-1.5 text-xs font-semibold text-stone-700 transition hover:bg-stone-50 dark:border-white/10 dark:bg-white/5 dark:text-gray-200 dark:hover:bg-white/10 cursor-pointer"
                    >
                        <svg class="h-3.5 w-3.5" wire:loading.class="animate-spin" wire:target="refreshAnalytics" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        <span>{{ __('naqsha.admin.analytics.refresh') }}</span>
                    </button>
                </div>
            </div>

            @if ($range === 'custom')
                <div class="mt-4 flex flex-wrap items-end gap-4 border-t border-stone-100 pt-4 dark:border-white/10">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-500 dark:text-gray-400">
                            {{ __('naqsha.admin.analytics.from_date') }}
                        </label>
                        <input
                            type="date"
                            wire:model.live="customFrom"
                            class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm font-medium text-stone-900 focus:border-amber-500 focus:ring-amber-500 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-stone-500 dark:text-gray-400">
                            {{ __('naqsha.admin.analytics.to_date') }}
                        </label>
                        <input
                            type="date"
                            wire:model.live="customTo"
                            class="rounded-xl border border-stone-200 bg-stone-50 px-3.5 py-2 text-sm font-medium text-stone-900 focus:border-amber-500 focus:ring-amber-500 dark:border-white/10 dark:bg-white/5 dark:text-white"
                        />
                    </div>
                </div>
            @endif
        </div>

        {{-- Hero KPI Cards (GA4 Style with Trend Deltas) --}}
        @php
            $kpis = [
                [
                    'label' => __('naqsha.admin.analytics.page_views'),
                    'value' => number_format($traffic['page_views']),
                    'sub' => __('naqsha.admin.analytics.pages_per_session', ['count' => $traffic['pages_per_session']]),
                    'delta' => $traffic['deltas']['views'],
                    'accent' => 'from-amber-500 to-yellow-600',
                    'iconBg' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>',
                ],
                [
                    'label' => __('naqsha.admin.analytics.clicks'),
                    'value' => number_format($traffic['clicks']),
                    'sub' => __('naqsha.admin.analytics.ctr_label', ['rate' => $traffic['ctr']]),
                    'delta' => $traffic['deltas']['clicks'],
                    'accent' => 'from-blue-500 to-indigo-600',
                    'iconBg' => 'bg-blue-500/10 text-blue-600 dark:text-blue-400',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 15l-2 5L9 9l11 4-5 2zm0 0l5 5"/>',
                ],
                [
                    'label' => __('naqsha.admin.analytics.unique_visitors'),
                    'value' => number_format($traffic['unique_visitors']),
                    'sub' => __('naqsha.admin.analytics.sessions_count', ['count' => number_format($traffic['sessions'])]),
                    'delta' => $traffic['deltas']['visitors'],
                    'accent' => 'from-emerald-500 to-teal-600',
                    'iconBg' => 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>',
                ],
                [
                    'label' => __('naqsha.admin.analytics.returning_visitors'),
                    'value' => number_format($traffic['returning_visitors']),
                    'sub' => $traffic['returning_rate'].'% '.__('naqsha.admin.analytics.returning_share'),
                    'delta' => null,
                    'accent' => 'from-purple-500 to-fuchsia-600',
                    'iconBg' => 'bg-purple-500/10 text-purple-600 dark:text-purple-400',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>',
                ],
                [
                    'label' => __('naqsha.admin.analytics.revenue'),
                    'value' => $money($averages['revenue']),
                    'sub' => number_format($averages['orders']).' '.__('naqsha.admin.analytics.orders_count').' · '.__('naqsha.admin.analytics.aov').': '.$money($averages['aov']),
                    'delta' => $traffic['deltas']['revenue'],
                    'accent' => 'from-stone-800 to-amber-700',
                    'iconBg' => 'bg-stone-900/10 text-stone-800 dark:bg-amber-500/10 dark:text-amber-300',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>',
                ],
                [
                    'label' => __('naqsha.admin.analytics.profit'),
                    'value' => $money($margin['margin']),
                    'sub' => __('naqsha.admin.analytics.profit_margin_desc', ['cost' => $money($margin['cogs']), 'percent' => $margin['margin_percent']]),
                    'delta' => $traffic['deltas']['profit'] ?? null,
                    'accent' => $margin['margin'] >= 0 ? 'from-emerald-600 to-green-500' : 'from-rose-600 to-red-500',
                    'iconBg' => $margin['margin'] >= 0 ? 'bg-emerald-500/10 text-emerald-600 dark:text-emerald-400' : 'bg-rose-500/10 text-rose-600 dark:text-rose-400',
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>',
                ],
            ];
        @endphp

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
            @foreach ($kpis as $kpi)
                <div class="relative overflow-hidden rounded-2xl border border-stone-200/80 bg-white p-5 shadow-sm transition hover:shadow-md dark:border-white/10 dark:bg-gray-900">
                    <div class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r {{ $kpi['accent'] }}"></div>
                    <div class="flex items-start justify-between gap-2">
                        <span class="text-xs font-semibold text-stone-500 dark:text-gray-400">{{ $kpi['label'] }}</span>
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl {{ $kpi['iconBg'] }}">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">{!! $kpi['icon'] !!}</svg>
                        </span>
                    </div>

                    <div class="mt-3 flex items-baseline gap-2">
                        <span class="text-2xl font-extrabold tracking-tight text-stone-950 dark:text-white">{{ $kpi['value'] }}</span>
                        @if ($kpi['delta'] !== null)
                            <span @class([
                                'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-bold',
                                'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' => $kpi['delta'] >= 0,
                                'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-400' => $kpi['delta'] < 0,
                            ]) dir="ltr">
                                {{ $kpi['delta'] >= 0 ? '↑' : '↓' }} {{ abs($kpi['delta']) }}%
                            </span>
                        @endif
                    </div>

                    <p class="mt-2 text-xs text-stone-500 dark:text-gray-400">{{ $kpi['sub'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Interactive Traffic Over Time Area Chart (Views, Visitors, Clicks) --}}
        <div
            x-data="{
                showViews: true,
                showVisitors: true,
                showClicks: true,
                hovered: null,
                points: @js($series),
            }"
            class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900"
        >
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.traffic_over_time') }}</h2>
                    <p class="text-xs text-stone-500 dark:text-gray-400">{{ __('naqsha.admin.analytics.traffic_over_time_help') }}</p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" @click="showViews = !showViews"
                        :class="showViews ? 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300' : 'border-stone-200 text-stone-400 dark:border-white/10'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition cursor-pointer">
                        <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                        <span>{{ __('naqsha.admin.analytics.page_views') }}</span>
                    </button>
                    <button type="button" @click="showVisitors = !showVisitors"
                        :class="showVisitors ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-stone-200 text-stone-400 dark:border-white/10'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition cursor-pointer">
                        <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                        <span>{{ __('naqsha.admin.analytics.unique_visitors') }}</span>
                    </button>
                    <button type="button" @click="showClicks = !showClicks"
                        :class="showClicks ? 'border-blue-300 bg-blue-50 text-blue-900 dark:border-blue-500/40 dark:bg-blue-500/15 dark:text-blue-300' : 'border-stone-200 text-stone-400 dark:border-white/10'"
                        class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition cursor-pointer">
                        <span class="h-2.5 w-2.5 rounded-full bg-blue-500"></span>
                        <span>{{ __('naqsha.admin.analytics.clicks') }}</span>
                    </button>
                </div>
            </div>

            {{-- Floating Hover Readout Bar --}}
            <div class="mt-4 flex min-h-[28px] flex-wrap items-center gap-4 text-xs">
                <template x-if="hovered !== null && points[hovered]">
                    <div class="flex flex-wrap items-center gap-4 rounded-lg bg-stone-50 px-3 py-1.5 dark:bg-white/5">
                        <span class="font-bold text-stone-900 dark:text-white" x-text="points[hovered].label"></span>
                        <span class="text-amber-700 dark:text-amber-400 font-semibold">{{ __('naqsha.admin.analytics.page_views') }}: <strong x-text="points[hovered].views"></strong></span>
                        <span class="text-emerald-700 dark:text-emerald-400 font-semibold">{{ __('naqsha.admin.analytics.unique_visitors') }}: <strong x-text="points[hovered].visitors"></strong></span>
                        <span class="text-blue-700 dark:text-blue-400 font-semibold">{{ __('naqsha.admin.analytics.clicks') }}: <strong x-text="points[hovered].clicks"></strong></span>
                    </div>
                </template>
                <template x-if="hovered === null">
                    <span class="text-stone-400 dark:text-gray-500">{{ __('naqsha.admin.analytics.hover_chart_hint') }}</span>
                </template>
            </div>

            <div class="mt-2 w-full overflow-x-auto" dir="ltr">
                <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}" class="h-64 w-full min-w-[600px]" @mouseleave="hovered = null">
                    <defs>
                        <linearGradient id="gradViews" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#f59e0b" stop-opacity="0.28"/>
                            <stop offset="100%" stop-color="#f59e0b" stop-opacity="0.0"/>
                        </linearGradient>
                        <linearGradient id="gradVisitors" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#10b981" stop-opacity="0.22"/>
                            <stop offset="100%" stop-color="#10b981" stop-opacity="0.0"/>
                        </linearGradient>
                        <linearGradient id="gradClicks" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.20"/>
                            <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.0"/>
                        </linearGradient>
                    </defs>

                    {{-- Horizontal Y-Axis Gridlines --}}
                    @for ($g = 0; $g <= 4; $g++)
                        @php
                            $gy = round($padT + ($plotH * $g / 4), 1);
                            $gVal = (int) round($yMax - ($yMax * $g / 4));
                        @endphp
                        <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $chartW - $padR }}" y2="{{ $gy }}"
                              stroke="currentColor" class="text-stone-200/80 dark:text-white/10" stroke-dasharray="3,4" stroke-width="1"/>
                        <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end"
                              class="fill-stone-400 text-[10px] font-medium">{{ $gVal }}</text>
                    @endfor

                    {{-- Areas & Lines --}}
                    <g x-show="showViews">
                        <path d="{{ $areaPath($viewsPts) }}" fill="url(#gradViews)"/>
                        <path d="{{ $linePath($viewsPts) }}" fill="none" stroke="#f59e0b" stroke-width="2.6" stroke-linejoin="round" stroke-linecap="round"/>
                    </g>
                    <g x-show="showVisitors">
                        <path d="{{ $areaPath($visitorsPts) }}" fill="url(#gradVisitors)"/>
                        <path d="{{ $linePath($visitorsPts) }}" fill="none" stroke="#10b981" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>
                    </g>
                    <g x-show="showClicks">
                        <path d="{{ $areaPath($clicksPts) }}" fill="url(#gradClicks)"/>
                        <path d="{{ $linePath($clicksPts) }}" fill="none" stroke="#3b82f6" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round"/>
                    </g>

                    {{-- X-Axis Labels & Interactive Hover Columns --}}
                    @php $labelStep = max(1, (int) ceil($seriesCount / 7)); @endphp
                    @foreach ($series as $idx => $row)
                        @php
                            $px = $viewsPts[$idx][0] ?? $padL;
                            $colW = $seriesCount > 1 ? $plotW / ($seriesCount - 1) : $plotW;
                        @endphp
                        @if ($idx % $labelStep === 0 || $idx === $seriesCount - 1)
                            <text x="{{ $px }}" y="{{ $chartH - 10 }}" text-anchor="middle"
                                  class="fill-stone-400 text-[10px] font-medium">{{ $row['label'] }}</text>
                        @endif

                        {{-- Highlight Line & Dots on Hover --}}
                        <line x-show="hovered === {{ $idx }}" x1="{{ $px }}" y1="{{ $padT }}" x2="{{ $px }}" y2="{{ $padT + $plotH }}"
                              stroke="#d97706" stroke-width="1" stroke-dasharray="3,3" opacity="0.7"/>
                        <circle x-show="hovered === {{ $idx }} && showViews" cx="{{ $px }}" cy="{{ $viewsPts[$idx][1] }}" r="4.5" fill="#f59e0b" stroke="#fff" stroke-width="2"/>
                        <circle x-show="hovered === {{ $idx }} && showVisitors" cx="{{ $px }}" cy="{{ $visitorsPts[$idx][1] }}" r="4" fill="#10b981" stroke="#fff" stroke-width="2"/>
                        <circle x-show="hovered === {{ $idx }} && showClicks" cx="{{ $px }}" cy="{{ $clicksPts[$idx][1] }}" r="4" fill="#3b82f6" stroke="#fff" stroke-width="2"/>

                        <rect
                            x="{{ max($padL, $px - $colW / 2) }}"
                            y="{{ $padT }}"
                            width="{{ max(8, $colW) }}"
                            height="{{ $plotH }}"
                            fill="transparent"
                            class="cursor-pointer"
                            @mouseenter="hovered = {{ $idx }}"
                        />
                    @endforeach
                </svg>
            </div>
        </div>

        {{-- Acquisition & Audience Row: Where Visitors Came From + New vs Returning & Devices --}}
        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Traffic Sources --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900 lg:col-span-7">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.traffic_sources') }}</h3>
                        <p class="text-xs text-stone-500 dark:text-gray-400">{{ __('naqsha.admin.analytics.traffic_sources_help') }}</p>
                    </div>
                </div>

                @if ($sources === [])
                    <div class="rounded-xl border border-dashed border-stone-200 p-8 text-center text-sm text-stone-500 dark:border-white/10 dark:text-gray-400">
                        {{ __('naqsha.admin.analytics.no_traffic_yet') }}
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($sources as $src)
                            <div>
                                <div class="mb-1.5 flex items-center justify-between gap-3 text-sm">
                                    <div class="flex items-center gap-2.5">
                                        <span class="h-3 w-3 rounded-full shrink-0" style="background-color: {{ $src['color'] }}"></span>
                                        <span class="font-semibold text-stone-900 dark:text-white">{{ $src['label'] }}</span>
                                        <span class="text-xs text-stone-400">({{ number_format($src['visitors']) }} {{ __('naqsha.admin.analytics.visitors_short') }})</span>
                                    </div>
                                    <div class="flex items-center gap-2 font-semibold">
                                        <span class="text-stone-900 dark:text-white">{{ number_format($src['visits']) }}</span>
                                        <span class="rounded-md bg-stone-100 px-1.5 py-0.5 text-[11px] text-stone-600 dark:bg-white/10 dark:text-gray-300">{{ $src['share'] }}%</span>
                                    </div>
                                </div>
                                <div class="h-2 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-white/10">
                                    <div class="h-full rounded-full transition-all" style="width: {{ max(2, $src['share']) }}%; background-color: {{ $src['color'] }}"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- New vs Returning Donut + Devices --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900 lg:col-span-5">
                <h3 class="text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.visitor_loyalty') }}</h3>
                <p class="text-xs text-stone-500 dark:text-gray-400">{{ __('naqsha.admin.analytics.visitor_loyalty_help') }}</p>

                <div class="mt-5 flex flex-col items-center gap-6 sm:flex-row">
                    {{-- SVG Donut Ring --}}
                    <div class="relative h-36 w-36 shrink-0">
                        <svg viewBox="0 0 140 140" class="h-full w-full -rotate-90">
                            <circle cx="70" cy="70" r="{{ $donutR }}" fill="none" stroke="currentColor" stroke-width="14" class="text-stone-100 dark:text-white/10"/>
                            @if ($traffic['unique_visitors'] > 0)
                                <circle cx="70" cy="70" r="{{ $donutR }}" fill="none" stroke="#10b981" stroke-width="14"
                                        stroke-dasharray="{{ $newLen }} {{ $donutC }}" stroke-dashoffset="0"/>
                                <circle cx="70" cy="70" r="{{ $donutR }}" fill="none" stroke="#9333ea" stroke-width="14"
                                        stroke-dasharray="{{ $returningLen }} {{ $donutC }}" stroke-dashoffset="-{{ $newLen }}"/>
                            @endif
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                            <span class="text-xl font-extrabold text-stone-950 dark:text-white">{{ $traffic['returning_rate'] }}%</span>
                            <span class="text-[10px] font-semibold text-stone-500 dark:text-gray-400">{{ __('naqsha.admin.analytics.returning_short') }}</span>
                        </div>
                    </div>

                    <div class="w-full space-y-3">
                        <div class="flex items-center justify-between rounded-xl bg-emerald-50/70 px-3.5 py-2.5 dark:bg-emerald-500/10">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>
                                <span class="text-xs font-semibold text-stone-800 dark:text-gray-200">{{ __('naqsha.admin.analytics.new_visitors') }}</span>
                            </div>
                            <span class="text-sm font-bold text-emerald-700 dark:text-emerald-400">{{ number_format($traffic['new_visitors']) }} ({{ $traffic['new_rate'] }}%)</span>
                        </div>
                        <div class="flex items-center justify-between rounded-xl bg-purple-50/70 px-3.5 py-2.5 dark:bg-purple-500/10">
                            <div class="flex items-center gap-2">
                                <span class="h-2.5 w-2.5 rounded-full bg-purple-600"></span>
                                <span class="text-xs font-semibold text-stone-800 dark:text-gray-200">{{ __('naqsha.admin.analytics.returning_visitors') }}</span>
                            </div>
                            <span class="text-sm font-bold text-purple-700 dark:text-purple-400">{{ number_format($traffic['returning_visitors']) }} ({{ $traffic['returning_rate'] }}%)</span>
                        </div>
                    </div>
                </div>

                {{-- Devices Breakdown --}}
                <div class="mt-6 border-t border-stone-100 pt-5 dark:border-white/10">
                    <h4 class="mb-3 text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-gray-400">{{ __('naqsha.admin.analytics.devices') }}</h4>
                    <div class="grid grid-cols-3 gap-2.5">
                        @foreach ($devices as $dev)
                            <div class="rounded-xl border border-stone-200/70 bg-stone-50/70 p-3 text-center dark:border-white/10 dark:bg-white/5">
                                <div class="text-xs font-semibold text-stone-500 dark:text-gray-400">{{ $dev['label'] }}</div>
                                <div class="mt-1 text-lg font-extrabold text-stone-950 dark:text-white">{{ $dev['share'] }}%</div>
                                <div class="text-[11px] text-stone-400">{{ number_format($dev['views']) }}</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Engagement Row: Top Viewed Pages + Top Clicks --}}
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.top_pages') }}</h3>
                @if ($topPages === [])
                    <p class="text-sm text-stone-500 dark:text-gray-400">{{ __('naqsha.common.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-stone-500 dark:text-gray-400">
                                <tr>
                                    <th class="pb-2 text-start font-semibold">{{ __('naqsha.admin.analytics.page_path') }}</th>
                                    <th class="pb-2 text-end font-semibold">{{ __('naqsha.admin.analytics.page_views') }}</th>
                                    <th class="pb-2 text-end font-semibold">{{ __('naqsha.admin.analytics.visitors_short') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topPages as $page)
                                    <tr class="border-t border-stone-100 dark:border-white/5">
                                        <td class="py-2.5 font-mono text-xs text-stone-800 dark:text-gray-200" dir="ltr">{{ $page['path'] }}</td>
                                        <td class="py-2.5 text-end font-semibold text-stone-950 dark:text-white">{{ number_format($page['views']) }}</td>
                                        <td class="py-2.5 text-end text-stone-500 dark:text-gray-400">{{ number_format($page['visitors']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.top_clicks') }}</h3>
                @if ($topClicks === [])
                    <p class="text-sm text-stone-500 dark:text-gray-400">{{ __('naqsha.common.empty') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="text-xs text-stone-500 dark:text-gray-400">
                                <tr>
                                    <th class="pb-2 text-start font-semibold">{{ __('naqsha.admin.analytics.click_target') }}</th>
                                    <th class="pb-2 text-start font-semibold">{{ __('naqsha.admin.analytics.page_path') }}</th>
                                    <th class="pb-2 text-end font-semibold">{{ __('naqsha.admin.analytics.clicks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($topClicks as $click)
                                    <tr class="border-t border-stone-100 dark:border-white/5">
                                        <td class="max-w-[200px] truncate py-2.5 font-medium text-stone-900 dark:text-white">{{ $click['target'] }}</td>
                                        <td class="py-2.5 font-mono text-xs text-stone-500 dark:text-gray-400" dir="ltr">{{ $click['path'] }}</td>
                                        <td class="py-2.5 text-end font-bold text-blue-600 dark:text-blue-400">{{ number_format($click['clicks']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Store Sales & Margin Section --}}
        <div class="grid gap-6 lg:grid-cols-2">
            {{-- Best-Selling Perfumes --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.best_selling_products') }}</h3>
                @if ($bestPerfumes->isEmpty())
                    <p class="text-sm text-stone-500 dark:text-gray-400">{{ __('naqsha.common.empty') }}</p>
                @else
                    <table class="w-full text-sm">
                        <thead class="text-xs text-stone-500 dark:text-gray-400">
                            <tr>
                                <th class="pb-2 text-start font-semibold">{{ __('naqsha.admin.products.label') }}</th>
                                <th class="pb-2 text-end font-semibold">{{ __('naqsha.admin.analytics.units') }}</th>
                                <th class="pb-2 text-end font-semibold">{{ __('naqsha.admin.analytics.revenue') }}</th>
                                <th class="pb-2 text-end font-semibold">{{ __('naqsha.admin.analytics.profit') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($bestPerfumes as $row)
                                <tr class="border-t border-stone-100 dark:border-white/5">
                                    <td class="py-2.5 font-medium text-stone-900 dark:text-white">{{ $localizedName($row->name_ar, $row->name_en) }}</td>
                                    <td class="py-2.5 text-end">{{ number_format($row->units) }}</td>
                                    <td class="py-2.5 text-end font-semibold text-amber-700 dark:text-amber-400">{{ $money($row->revenue) }}</td>
                                    <td class="py-2.5 text-end font-semibold {{ ((float) ($row->profit ?? 0)) >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                        {{ $money($row->profit ?? 0) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{-- Gross Margin --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.margin') }}</h3>
                <div class="grid grid-cols-2 gap-4">
                    @foreach ([
                        ['label' => __('naqsha.admin.analytics.revenue'), 'value' => $money($margin['revenue']), 'tone' => 'text-stone-950 dark:text-white'],
                        ['label' => __('naqsha.admin.analytics.cogs'), 'value' => $money($margin['cogs']), 'tone' => 'text-stone-700 dark:text-gray-300'],
                        ['label' => __('naqsha.admin.analytics.gross_margin'), 'value' => $money($margin['margin']), 'tone' => $margin['margin'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'],
                        ['label' => __('naqsha.admin.analytics.margin_percent'), 'value' => $margin['margin_percent'].'%', 'tone' => $margin['margin'] >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'],
                    ] as $stat)
                        <div class="rounded-xl border border-stone-100 bg-stone-50/70 p-3.5 dark:border-white/5 dark:bg-white/5">
                            <div class="text-xs text-stone-500 dark:text-gray-400">{{ $stat['label'] }}</div>
                            <div class="mt-1 text-lg font-bold {{ $stat['tone'] }}">{{ $stat['value'] }}</div>
                        </div>
                    @endforeach
                </div>
                <p class="mt-3 text-xs text-stone-400">{{ __('naqsha.admin.analytics.margin_note') }}</p>
            </div>

            {{-- Delivery Zones --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.zones') }}</h3>
                @if ($zones->isEmpty())
                    <p class="text-sm text-stone-500 dark:text-gray-400">{{ __('naqsha.common.empty') }}</p>
                @else
                    <table class="w-full text-sm">
                        <tbody>
                            @foreach ($zones as $zone)
                                <tr class="border-t border-stone-100 first:border-0 dark:border-white/5">
                                    <td class="py-2.5 font-medium text-stone-900 dark:text-white">{{ $localizedName($zone->area_name_ar, $zone->area_name_en) ?: '—' }}</td>
                                    <td class="py-2.5 text-end">{{ number_format($zone->orders_count) }}</td>
                                    <td class="py-2.5 text-end font-semibold">{{ $money($zone->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{-- Payment Split --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.payment_split') }}</h3>
                @if ($paymentSplit->isEmpty())
                    <p class="text-sm text-stone-500 dark:text-gray-400">{{ __('naqsha.common.empty') }}</p>
                @else
                    <table class="w-full text-sm">
                        <tbody>
                            @foreach ($paymentSplit as $row)
                                <tr class="border-t border-stone-100 first:border-0 dark:border-white/5">
                                    <td class="py-2.5 font-medium text-stone-900 dark:text-white">{{ PaymentMethod::from($row->payment_method)->label() }}</td>
                                    <td class="py-2.5 text-end">{{ number_format($row->orders_count) }}</td>
                                    <td class="py-2.5 text-end font-semibold">{{ $money($row->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            @if ($cansEnabled)
                {{-- Optional Gift Cans & Hospitality Analytics --}}
                @foreach ([
                    ['heading' => __('naqsha.admin.analytics.best_selling_cans'), 'rows' => $bestCans],
                    ['heading' => __('naqsha.admin.analytics.best_selling_items'), 'rows' => $bestItems],
                ] as $block)
                    <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900">
                        <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ $block['heading'] }}</h3>
                        @if ($block['rows']->isEmpty())
                            <p class="text-sm text-stone-500 dark:text-gray-400">{{ __('naqsha.common.empty') }}</p>
                        @else
                            <table class="w-full text-sm">
                                <tbody>
                                    @foreach ($block['rows'] as $row)
                                        <tr class="border-t border-stone-100 first:border-0 dark:border-white/5">
                                            <td class="py-2">{{ $localizedName($row->name_ar, $row->name_en) }}</td>
                                            <td class="py-2 text-end">{{ number_format($row->units) }}</td>
                                            <td class="py-2 text-end font-semibold">{{ $money($row->revenue) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                @endforeach
            @endif

            {{-- Conversion Funnel --}}
            <div class="rounded-2xl border border-stone-200/80 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-gray-900 lg:col-span-2">
                <h3 class="mb-4 text-base font-bold text-stone-950 dark:text-white">{{ __('naqsha.admin.analytics.funnel') }}</h3>
                <div class="space-y-3.5">
                    @php $peak = max(1, collect($funnel)->max('sessions')); @endphp
                    @foreach ($funnel as $step)
                        <div>
                            <div class="flex justify-between text-sm">
                                <span class="font-medium text-stone-800 dark:text-gray-200">{{ $step['label'] }}</span>
                                <span class="font-semibold text-stone-950 dark:text-white">
                                    {{ number_format($step['sessions']) }}
                                    @if (! $loop->first && $step['drop_off'] > 0)
                                        <span class="text-xs text-rose-600 dark:text-rose-400">− {{ $step['drop_off'] }}%</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-stone-100 dark:bg-white/10">
                                <div class="h-full rounded-full bg-gradient-to-r from-amber-500 to-amber-600 transition-all"
                                     style="width: {{ round($step['sessions'] / $peak * 100, 1) }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
