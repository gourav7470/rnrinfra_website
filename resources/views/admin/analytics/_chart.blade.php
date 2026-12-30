@php
    $pts = collect($points ?? [])->values();
    $count = $pts->count();
    $total = (float) $pts->sum(fn ($p) => (float) ($p->value ?? 0));
    $rawMax = $count ? (float) $pts->max(fn ($p) => (float) ($p->value ?? 0)) : 0.0;
    $yMax = max(1.0, (float) ceil($rawMax > 0 ? $rawMax * 1.15 : 1.0));
    if ($rawMax >= 1 && $rawMax <= 5) {
        $yMax = max(2.0, (float) ceil($rawMax + 1));
    }
    $palette = ['#0891b2', '#0d9488', '#f59e0b', '#6366f1', '#ec4899', '#10b981', '#0f172a'];
    $chartId = 'rnrChart_' . md5((string) $title . '_' . (string) ($type ?? 'bars'));
    $badgeMap = [
        'line' => 'Trend',
        'column' => 'Column Chart',
        'donut' => 'Share Donut',
        'funnel' => 'Conversion Funnel',
        'bars' => 'Ranking Graph',
    ];
@endphp

<div class="rnr-chart-card bg-white rounded-2xl border border-slate-200 p-5 shadow-sm flex flex-col justify-between">
    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5 mb-3">
        <div class="min-w-0">
            <h3 class="font-extrabold text-base text-[#0d1b2a] truncate">{{ $title }}</h3>
            @if(!empty($subtitle))
                <p class="text-xs text-slate-400 mt-0.5">{{ $subtitle }}</p>
            @endif
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <span class="rnr-badge-mini px-2.5 py-0.5 rounded-full font-bold bg-cyan-50 text-cyan-700 border border-cyan-200">
                {{ $badgeMap[$type ?? 'bars'] ?? 'Graph' }}
            </span>
        </div>
    </div>

    @if($count === 0)
        <div class="py-10 text-center">
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 mx-auto mb-2 flex items-center justify-center">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M7 15l4-4 4 3 5-6"/></svg>
            </div>
            <p class="text-sm text-slate-400">No activity recorded for this range yet.</p>
        </div>

    @elseif(($type ?? '') === 'line')
        @php
            $W = 480; $H = 205; $padL = 38; $padR = 18; $padT = 20; $padB = 34;
            $plotW = $W - $padL - $padR;
            $plotH = $H - $padT - $padB;
            $y0 = $padT + $plotH;
            $coords = [];
            if ($count === 1) {
                $val = (float) ($pts[0]->value ?? 0);
                $cx = $padL + ($plotW / 2);
                $cy = $y0 - ($val / $yMax) * $plotH;
                $coords[] = ['x' => $cx, 'y' => $cy, 'label' => (string) $pts[0]->label, 'value' => $pts[0]->value];
                $leftX = max($padL + 10, $cx - 110);
                $rightX = min($W - $padR - 10, $cx + 110);
                $linePath = sprintf('M %.2F,%.2F C %.2F,%.2F %.2F,%.2F %.2F,%.2F C %.2F,%.2F %.2F,%.2F %.2F,%.2F',
                    $leftX, $y0,
                    $leftX + 45, $y0, $cx - 45, $cy, $cx, $cy,
                    $cx + 45, $cy, $rightX - 45, $y0, $rightX, $y0
                );
                $areaPath = $linePath . ' Z';
            } else {
                $stepX = $plotW / max(1, $count - 1);
                foreach ($pts as $i => $p) {
                    $val = (float) ($p->value ?? 0);
                    $coords[] = [
                        'x' => $padL + ($i * $stepX),
                        'y' => $y0 - ($val / $yMax) * $plotH,
                        'label' => (string) $p->label,
                        'value' => $p->value,
                    ];
                }
                $linePath = sprintf('M %.2F,%.2F', $coords[0]['x'], $coords[0]['y']);
                for ($i = 1; $i < count($coords); $i++) {
                    $px = $coords[$i - 1]['x']; $py = $coords[$i - 1]['y'];
                    $cx = $coords[$i]['x']; $cy = $coords[$i]['y'];
                    $mx = ($px + $cx) / 2;
                    $linePath .= sprintf(' C %.2F,%.2F %.2F,%.2F %.2F,%.2F', $mx, $py, $mx, $cy, $cx, $cy);
                }
                $areaPath = $linePath . sprintf(' L %.2F,%.2F L %.2F,%.2F Z', end($coords)['x'], $y0, $coords[0]['x'], $y0);
            }
            $yTicks = [0, round($yMax / 2, 1), round($yMax, 1)];
            $xLabelStep = max(1, (int) ceil($count / 6));
        @endphp
        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="rnr-chart-svg" role="img" aria-label="{{ $title }}">
            <defs>
                <linearGradient id="{{ $chartId }}_grad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#06b6d4" stop-opacity="0.32"/>
                    <stop offset="100%" stop-color="#06b6d4" stop-opacity="0.02"/>
                </linearGradient>
            </defs>
            @foreach($yTicks as $tick)
                @php
                    $gy = $y0 - ($tick / $yMax) * $plotH;
                @endphp
                <line x1="{{ $padL }}" y1="{{ number_format($gy, 2, '.', '') }}" x2="{{ $W - $padR }}" y2="{{ number_format($gy, 2, '.', '') }}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="{{ $tick == 0 ? '0' : '3,3' }}"/>
                <text x="{{ $padL - 7 }}" y="{{ number_format($gy + 4, 2, '.', '') }}" text-anchor="end" font-size="10.5" fill="#64748b" font-weight="600">{{ rtrim(rtrim(number_format($tick, 1, '.', ''), '0'), '.') }}</text>
            @endforeach

            <path d="{{ $areaPath }}" fill="url(#{{ $chartId }}_grad)"/>
            <path d="{{ $linePath }}" fill="none" stroke="#0891b2" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>

            @foreach($coords as $i => $pt)
                @php
                    $px = number_format($pt['x'], 2, '.', '');
                    $py = number_format($pt['y'], 2, '.', '');
                @endphp
                @if($count === 1)
                    <line x1="{{ $px }}" y1="{{ $py }}" x2="{{ $px }}" y2="{{ $y0 }}" stroke="#06b6d4" stroke-width="1.5" stroke-dasharray="3,3" opacity="0.65"/>
                    <circle cx="{{ $px }}" cy="{{ $py }}" r="10" fill="#06b6d4" opacity="0.16"/>
                @endif
                <circle cx="{{ $px }}" cy="{{ $py }}" r="4.5" fill="#ffffff" stroke="#0891b2" stroke-width="2.5"/>
                @if($count <= 6)
                    <text x="{{ $px }}" y="{{ max(13, $pt['y'] - 9) }}" text-anchor="middle" font-size="11" font-weight="700" fill="#0d1b2a">{{ $pt['value'] }}</text>
                @endif
                <circle cx="{{ $px }}" cy="{{ $py }}" r="13" fill="transparent" class="cursor-pointer"
                        data-rnr-tip="{{ $pt['label'] }}: {{ $pt['value'] }}"/>
                @if($i % $xLabelStep === 0 || $i === $count - 1)
                    <text x="{{ $px }}" y="{{ $H - 10 }}" text-anchor="middle" font-size="10.5" fill="#475569" font-weight="600">{{ \Illuminate\Support\Str::limit($pt['label'], 11) }}</text>
                @endif
            @endforeach
        </svg>

    @elseif(($type ?? '') === 'column')
        @php
            $W = 480; $H = 205; $padL = 38; $padR = 16; $padT = 22; $padB = 36;
            $plotW = $W - $padL - $padR;
            $plotH = $H - $padT - $padB;
            $y0 = $padT + $plotH;
            $slotW = $plotW / max(1, $count);
            $barW = min(40.0, max(10.0, $slotW * 0.56));
            $yTicks = [0, round($yMax / 2, 1), round($yMax, 1)];
            $xLabelStep = $count > 10 ? max(1, (int) ceil($count / 8)) : 1;
            $barColor = str_contains(strtolower((string)$title), 'hourly') ? '#0d9488' : (str_contains(strtolower((string)$title), 'weekly') ? '#6366f1' : '#0891b2');
        @endphp
        <svg viewBox="0 0 {{ $W }} {{ $H }}" class="rnr-chart-svg" role="img" aria-label="{{ $title }}">
            <defs>
                <linearGradient id="{{ $chartId }}_col" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="{{ $barColor }}" stop-opacity="0.95"/>
                    <stop offset="100%" stop-color="#0f172a" stop-opacity="0.88"/>
                </linearGradient>
            </defs>
            @foreach($yTicks as $tick)
                @php
                    $gy = $y0 - ($tick / $yMax) * $plotH;
                @endphp
                <line x1="{{ $padL }}" y1="{{ number_format($gy, 2, '.', '') }}" x2="{{ $W - $padR }}" y2="{{ number_format($gy, 2, '.', '') }}" stroke="#e2e8f0" stroke-width="1" stroke-dasharray="{{ $tick == 0 ? '0' : '3,3' }}"/>
                <text x="{{ $padL - 7 }}" y="{{ number_format($gy + 4, 2, '.', '') }}" text-anchor="end" font-size="10.5" fill="#64748b" font-weight="600">{{ rtrim(rtrim(number_format($tick, 1, '.', ''), '0'), '.') }}</text>
            @endforeach

            @foreach($pts as $i => $p)
                @php
                    $val = (float) ($p->value ?? 0);
                    $bh = $val > 0 ? max(5.0, ($val / $yMax) * $plotH) : 2.0;
                    $bx = $padL + ($i * $slotW) + (($slotW - $barW) / 2);
                    $by = $y0 - $bh;
                    $midX = $bx + ($barW / 2);
                @endphp
                <rect x="{{ number_format($bx, 2, '.', '') }}" y="{{ number_format($by, 2, '.', '') }}"
                      width="{{ number_format($barW, 2, '.', '') }}" height="{{ number_format($bh, 2, '.', '') }}"
                      rx="6" fill="url(#{{ $chartId }}_col)" class="rnr-col-bar cursor-pointer"
                      data-rnr-tip="{{ $p->label }}: {{ $p->value }}"/>
                @if($count <= 12)
                    <text x="{{ number_format($midX, 2, '.', '') }}" y="{{ number_format(max(12, $by - 5), 2, '.', '') }}" text-anchor="middle" font-size="11" font-weight="700" fill="#0d1b2a">{{ $p->value }}</text>
                @endif
                @if($i % $xLabelStep === 0 || $i === $count - 1)
                    <text x="{{ number_format($midX, 2, '.', '') }}" y="{{ $H - 12 }}" text-anchor="middle" font-size="10.5" fill="#475569" font-weight="600">{{ \Illuminate\Support\Str::limit((string) $p->label, 10) }}</text>
                @endif
            @endforeach
        </svg>

    @elseif(($type ?? '') === 'donut')
        @php
            $R = 60; $C = 2 * M_PI * $R;
            $offset = 0.0;
        @endphp
        <div class="rnr-donut-wrap">
            <div class="shrink-0 mx-auto sm:mx-0" style="width: 170px; height: 170px;">
                <svg viewBox="0 0 180 180" class="w-full h-full" role="img" aria-label="{{ $title }}">
                    <circle cx="90" cy="90" r="{{ $R }}" fill="none" stroke="#e2e8f0" stroke-width="24"/>
                    @if($total > 0)
                        @foreach($pts as $i => $p)
                            @php
                                $val = (float) ($p->value ?? 0);
                                $share = $val / $total;
                                $dashLen = $share * $C;
                                $color = $palette[$i % count($palette)];
                                $pct = round($share * 100, 1);
                            @endphp
                            @if($val > 0)
                            <circle cx="90" cy="90" r="{{ $R }}" fill="none"
                                    stroke="{{ $color }}" stroke-width="24"
                                    stroke-dasharray="{{ number_format($dashLen, 3, '.', '') }} {{ number_format($C, 3, '.', '') }}"
                                    stroke-dashoffset="{{ number_format(-$offset, 3, '.', '') }}"
                                    transform="rotate(-90 90 90)"
                                    class="rnr-donut-slice"
                                    data-rnr-tip="{{ $p->label ?: 'Unknown' }}: {{ $p->value }} ({{ $pct }}%)"/>
                            @endif
                            @php
                                $offset += $dashLen;
                            @endphp
                        @endforeach
                    @endif
                    <text x="90" y="86" text-anchor="middle" font-size="22" font-weight="800" fill="#0d1b2a">{{ number_format($total, 0) }}</text>
                    <text x="90" y="105" text-anchor="middle" font-size="11" font-weight="600" fill="#64748b">TOTAL</text>
                </svg>
            </div>
            <div class="rnr-donut-legend">
                @foreach($pts as $i => $p)
                    @php
                        $val = (float) ($p->value ?? 0);
                        $pct = $total > 0 ? round(100 * $val / $total, 1) : 0;
                        $color = $palette[$i % count($palette)];
                    @endphp
                    <div class="rnr-legend-row text-xs sm:text-sm cursor-default"
                         data-rnr-tip="{{ $p->label ?: 'Unknown' }}: {{ $p->value }} ({{ $pct }}%)">
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-3 h-3 rounded-full shrink-0" style="background: {{ $color }};"></span>
                            <span class="font-semibold text-slate-700 truncate">{{ $p->label ?: 'Unknown' }}</span>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <strong class="text-[#0d1b2a]">{{ $p->value }}</strong>
                            <span class="rnr-badge-mini px-2 py-0.5 rounded-full font-bold bg-slate-100 text-slate-600">{{ $pct }}%</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    @elseif(($type ?? '') === 'funnel')
        @php
            $funnelBase = max(1.0, (float) ($pts->first()->value ?? 0), $rawMax);
            $funnelColors = ['#0f172a', '#0891b2', '#06b6d4', '#0d9488', '#10b981', '#059669'];
        @endphp
        <div class="space-y-2 py-1">
            @foreach($pts as $i => $p)
                @php
                    $val = (float) ($p->value ?? 0);
                    $pctOfTop = round(100 * $val / $funnelBase, 1);
                    $barWidth = $val > 0 ? max(22.0, min(100.0, $pctOfTop)) : 18.0;
                    $bg = $funnelColors[$i % count($funnelColors)];
                @endphp
                <div class="rnr-funnel-row text-xs sm:text-sm" data-rnr-tip="{{ $p->label }}: {{ $p->value }} ({{ $pctOfTop }}% of start)">
                    <div class="font-semibold text-slate-700 truncate">{{ $p->label }}</div>
                    <div class="flex justify-center">
                        <div class="h-7 rounded-lg flex items-center justify-center text-white text-xs font-bold shadow-sm transition-all"
                             style="width: {{ $barWidth }}%; background: {{ $bg }}; opacity: {{ $val > 0 ? '1' : '0.32' }};">
                            {{ $p->value }}
                        </div>
                    </div>
                    <div class="text-right font-bold text-[#0d1b2a] whitespace-nowrap">{{ $pctOfTop }}%</div>
                </div>
            @endforeach
        </div>

    @else
        @php
            $barMax = max(1.0, $rawMax);
        @endphp
        <div class="space-y-3 py-1">
            @foreach($pts as $i => $p)
                @php
                    $val = (float) ($p->value ?? 0);
                    $pctMax = round(100 * $val / $barMax, 1);
                    $share = $total > 0 ? round(100 * $val / $total, 1) : 0;
                    $color = $palette[$i % count($palette)];
                @endphp
                <div class="cursor-default" data-rnr-tip="{{ $p->label }}: {{ $p->value }} ({{ $share }}%)">
                    <div class="flex items-center justify-between text-xs sm:text-sm font-medium text-slate-700 gap-2">
                        <span class="flex items-center gap-2 min-w-0">
                            <span class="rnr-badge-mini w-5 h-5 rounded-md bg-slate-100 text-[#0d1b2a] font-extrabold inline-flex items-center justify-center shrink-0">{{ $i + 1 }}</span>
                            <span class="truncate font-semibold">{{ $p->label ?: 'Unknown' }}</span>
                        </span>
                        <span class="font-bold text-[#0d1b2a] shrink-0">{{ $p->value }} <span class="text-xs font-medium text-slate-400">({{ $share }}%)</span></span>
                    </div>
                    <div class="rnr-bar-track">
                        <div class="rnr-bar-fill" style="width: {{ max($val > 0 ? 4 : 0, $pctMax) }}%; background: {{ $color }};"></div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
