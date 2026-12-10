{{-- UAS 16 - Advanced Analytics. Parameter: $analytics (App\Services\DashboardAnalytics::summary). --}}
@php
    $kpi = $analytics['kpi'];
    $perCourse = $analytics['perCourse'];
    $trend = $analytics['trend'];

    // ---- Grafik 1: lebar bar relatif terhadap nilai terbesar ----
    $maxCourse = max(1, (int) ($perCourse->max('total') ?? 0));

    // ---- Grafik 2: koordinat SVG ----
    $w = 560; $h = 260; $padL = 40; $padR = 24; $padT = 28; $padB = 38;
    $maxTrend = max(4, (int) collect($trend)->max('total'));
    $step = (int) ceil($maxTrend / 4);
    $yMax = $step * 4;
    $count = count($trend);
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;
    $points = [];
    foreach ($trend as $i => $row) {
        $x = $padL + ($count > 1 ? $plotW * $i / ($count - 1) : $plotW / 2);
        $y = $padT + $plotH - ($row['total'] / $yMax) * $plotH;
        $points[] = ['x' => round($x, 1), 'y' => round($y, 1), 'total' => $row['total'], 'label' => $row['label']];
    }
    $polyline = collect($points)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
@endphp

<section class="mt-4" aria-labelledby="analytics-title">
    <div class="kk-section-head">
        <h2 id="analytics-title">Analytics Dashboard</h2>
    </div>

    {{-- KPI tambahan (semua dari query database) --}}
    <div class="kk-kpis mb-3">
        <div class="kk-kpi">
            <small>Total Enrollment</small>
            <strong>{{ number_format($kpi['totalEnrollment'], 0, ',', '.') }}</strong>
            <em>COUNT seluruh pendaftaran</em>
        </div>
        <div class="kk-kpi">
            <small>Course Paling Diminati</small>
            <strong>{{ $kpi['topCourse'] }}</strong>
            <em>{{ $kpi['topCourseTotal'] }} pendaftar</em>
        </div>
        <div class="kk-kpi">
            <small>Rata-rata Enrollment / Course</small>
            <strong>{{ number_format($kpi['avgPerCourse'], 1, ',', '.') }}</strong>
            <em>Total enrollment ÷ total course</em>
        </div>
        <div class="kk-kpi">
            <small>Pemakaian Total Kuota</small>
            <strong>{{ number_format($kpi['quotaUsage'], 1, ',', '.') }}%</strong>
            <em>{{ $kpi['totalEnrollment'] }} dari {{ number_format($kpi['totalQuota'], 0, ',', '.') }} kursi</em>
        </div>
    </div>

    <div class="row g-3">
        {{-- Grafik 1: Enrollment per Course --}}
        <div class="col-lg-6">
            <div class="kk-panel h-100">
                <h3 class="kk-panel-title">Enrollment per Course</h3>
                <p class="kk-chart-sub">Jumlah enrollment pada maksimal {{ $analytics['topCourses'] }} course teratas. Menjawab: course mana yang paling diminati?</p>
                <div class="kk-legend"><i></i> Jumlah enrollment</div>

                @forelse ($perCourse as $row)
                    @if ($loop->first) <div class="kk-hbars"> @endif
                    <div>
                        <div class="kk-hbar-head"><span title="{{ $row->name }}">{{ $row->name }}</span><b>{{ $row->total }}</b></div>
                        <div class="kk-hbar-track" role="img" aria-label="{{ $row->name }}: {{ $row->total }} enrollment">
                            <span style="width: {{ round($row->total / $maxCourse * 100) }}%"></span>
                        </div>
                    </div>
                    @if ($loop->last) </div> @endif
                @empty
                    <p class="kk-chart-empty">Belum ada data enrollment.</p>
                @endforelse
            </div>
        </div>

        {{-- Grafik 2: Trend Enrollment --}}
        <div class="col-lg-6">
            <div class="kk-panel h-100">
                <h3 class="kk-panel-title">Trend Enrollment {{ $analytics['months'] }} Bulan</h3>
                <p class="kk-chart-sub">Perkembangan jumlah pendaftaran berdasarkan waktu, dari bulan terlama ke terbaru.</p>
                <div class="kk-legend"><i></i> Jumlah enrollment per bulan</div>

                <svg class="kk-linechart" viewBox="0 0 {{ $w }} {{ $h }}" role="img"
                     aria-label="Grafik garis tren enrollment {{ $analytics['months'] }} bulan terakhir">
                    @for ($t = 0; $t <= 4; $t++)
                        @php $gy = $padT + $plotH - ($plotH / 4) * $t; @endphp
                        <line class="grid" x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $w - $padR }}" y2="{{ $gy }}"/>
                        <text class="axis" x="{{ $padL - 8 }}" y="{{ $gy + 4 }}" text-anchor="end">{{ $step * $t }}</text>
                    @endfor

                    <polyline class="line" points="{{ $polyline }}"/>

                    @foreach ($points as $p)
                        <circle class="dot" cx="{{ $p['x'] }}" cy="{{ $p['y'] }}" r="5"><title>{{ $p['label'] }}: {{ $p['total'] }} enrollment</title></circle>
                        <text class="val" x="{{ $p['x'] }}" y="{{ $p['y'] - 11 }}">{{ $p['total'] }}</text>
                        <text class="axis" x="{{ $p['x'] }}" y="{{ $h - 14 }}" text-anchor="middle">{{ $p['label'] }}</text>
                    @endforeach
                </svg>
            </div>
        </div>
    </div>
</section>
