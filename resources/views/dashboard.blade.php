<?php

error_reporting(0);

// Info Responden dari kuesioner IKM v2 (ppm_kuesioner). Filter sama dengan beranda: ?Tahun=YYYY&perusahaan=KODE.
// Satu kuesioner = satu responden x satu desa x satu perusahaan.
$laporanIkm = app(\App\Services\IkmLaporan::class);
$pf = $laporanIkm->publikFilter(request());
$hasil = $laporanIkm->build(($pf['filter'])($pf['tahun']));
$jumlah = (int) $hasil['jumlah'];
$profil = $hasil['profil'];

$baris = fn (array $pasangan) => collect($pasangan)->map(fn ($n, $label) => ['label' => (string) $label, 'total' => (int) $n])->values()->all();

// Pekerjaan diisi bebas: tampilkan 6 terbanyak, sisanya digabung "Lainnya"
$pekerjaan = $profil['pekerjaan'];
if (count($pekerjaan) > 7) {
    $sisa = array_sum(array_slice($pekerjaan, 6));
    $pekerjaan = array_slice($pekerjaan, 0, 6, true) + ['Lainnya' => $sisa];
}

// A8: hanya kategori yang dipilih, terbanyak dulu (master bisa berisi puluhan kategori)
$programDipilih = $hasil['program']['kategori_dipilih'];

$c1 = collect($hasil['c1']['opsi'])->map(fn ($o) => $o['n'])->all();
$usiaInfo = $profil['usia']['rata'] !== null
    ? 'Usia rata-rata ' . number_format($profil['usia']['rata'], 1, ',', '.') . ' tahun (termuda ' . $profil['usia']['min'] . ', tertua ' . $profil['usia']['max'] . ').'
    : null;

$warna = ['#EA580C', '#2563EB', '#059669', '#7C3AED', '#F59E0B', '#0891B2', '#DC2626', '#64748B'];
$sections = [
    ['key' => 'penerimaManfaat', 'title' => 'Penerima Manfaat (A7)', 'data' => $baris($profil['penerima_manfaat']), 'colors' => ['#059669', '#94A3B8'], 'persen' => $jumlah],
    ['key' => 'jenkel', 'title' => 'Jenis Kelamin (A5)', 'data' => $baris($profil['jenis_kelamin']), 'colors' => ['#1D4ED8', '#DC2626'], 'persen' => $jumlah],
    ['key' => 'umur', 'title' => 'Kelompok Usia (A4)', 'data' => $baris($profil['kelompok_usia']), 'colors' => $warna, 'persen' => $jumlah, 'note' => $usiaInfo],
    ['key' => 'pekerjaan', 'title' => 'Pekerjaan (A6)', 'data' => $baris($pekerjaan), 'colors' => $warna, 'persen' => $jumlah],
    ['key' => 'program', 'title' => 'Program yang Diketahui (A8)', 'data' => $baris($programDipilih), 'colors' => array_fill(0, max(1, count($programDipilih)), '#EA580C'), 'persen' => $jumlah, 'chart' => 'bar',
        'note' => 'Hanya kategori yang dipilih responden (' . count($programDipilih) . ' dari ' . count($hasil['program']['kategori']) . ' kategori). '
            . 'Responden boleh memilih lebih dari satu kategori, jadi jumlahnya bisa melebihi total responden. Persentase dihitung dari jumlah responden; '
            . $hasil['program']['responden_tidak_memilih'] . ' responden tidak memilih program.'],
    ['key' => 'c1', 'title' => 'Tahu Ada Program PPM di Desa (C1)', 'data' => $baris($c1), 'colors' => ['#059669', '#DC2626'], 'persen' => $jumlah],
];

?>
<!doctype html>
<html lang="en">

<head>
    @include('partials.google-tag')
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>E-SKM PPM Bayan Group - Info Responden</title>
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        primary: "#ff8800",
                    },
                    borderRadius: {
                        DEFAULT: "1.5rem",
                        lg: "2rem",
                        xl: "2.5rem",
                        full: "9999px"
                    },
                    fontFamily: {
                        headline: ["Manrope"],
                        body: ["Manrope"],
                        label: ["Manrope"]
                    }
                },
            },
        }
    </script>

    <style>
        body {
            font-family: 'Manrope', sans-serif;
        }

        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }

        .bagian-menu {
            width: 270px;
            padding: 0.65rem;
        }

@include('partials.filter-ui-styles', ['chipMinWidth' => '152px'])
    </style>
</head>

<body class="bg-slate-100 text-slate-900 min-h-screen flex flex-col">
    <div id="loadingOverlay" class="hidden fixed inset-0 z-[999] bg-white/70 backdrop-blur-sm items-center justify-center">
        <div class="bg-white border border-slate-200 shadow-lg rounded-full px-5 py-3 flex items-center gap-2 text-[12px] font-black text-[#FF8800]">
            <span class="material-symbols-outlined animate-spin">progress_activity</span>
            Memuat data...
        </div>
    </div>

@include('partials.top-nav-filters', [
    'routeBase' => '/dashboard',
    'selectedYear' => $pf['tahun'],
    'yearOptions' => $pf['tahun_list'],
    'perusahaanOptions' => $pf['perusahaan_opsi'],
    'selectedPerusahaan' => $pf['perusahaan'],
    'brandTitle' => 'E-SKM PPM Bayan Group',
    'showHomeButton' => true,
    'showAdminButton' => false,
    'enableLoadingNav' => true,
    'navClass' => 'shrink-0 sticky top-0 bg-white shadow-sm z-50 px-4 lg:px-8 py-1.5',
    'containerClass' => 'max-w-full px-2 lg:px-16 mx-auto flex items-center justify-between gap-3 flex-wrap lg:flex-nowrap',
    'filterWrapperClass' => 'flex items-center gap-2 lg:gap-4 flex-nowrap',
    'brandTitleClass' => 'text-xs font-extrabold tracking-tight text-[#FF8800]',
])

    <main class="flex-1 px-4 lg:px-8 py-4 overflow-auto">
        <div class="px-2 lg:px-16 mb-3 flex flex-wrap items-end justify-between gap-2">
            <div>
                <h1 class="text-lg lg:text-xl font-black text-slate-900">Info Responden</h1>
                <p class="text-xs lg:text-sm text-slate-500">
                    Tahun {{ $pf['tahun'] }} · {{ $hasil['filter']['perusahaan_nama'] }} ·
                    <b class="text-[#EA580C]">{{ number_format($jumlah, 0, ',', '.') }}</b> responden
                    <span class="hidden sm:inline">(1 kuesioner = 1 responden × 1 desa × 1 perusahaan)</span>
                </p>
            </div>
        </div>
        @if ($jumlah === 0)
            <div class="mx-2 lg:mx-16 mb-3 rounded-xl border border-orange-200 bg-orange-50 px-4 py-3 text-sm text-orange-800">
                Belum ada kuesioner untuk filter ini. Coba pilih tahun atau perusahaan lain.
            </div>
        @endif
        <div class="px-2 lg:px-16 grid grid-cols-1 xl:grid-cols-2 gap-1">
            @foreach ($sections as $section)
                @include('partials.dashboard-section-pair', ['section' => $section])
            @endforeach
        </div>
    </main>

@include('partials.filter-ui-script', [
    'enableLoadingOverlay' => true,
    'loadingOverlaySelector' => '#loadingOverlay',
    'loadingNavSelector' => '.js-nav',
])

    <script>

        const makeBarChart = (el, labels, series, colors) => new ApexCharts(el, {
            series: [{ name: 'Responden', data: series }],
            chart: { type: 'bar', height: Math.max(218, labels.length * 34 + 50), width: '100%', toolbar: { show: false }, fontFamily: 'Manrope, sans-serif' },
            plotOptions: { bar: { horizontal: true, distributed: true, borderRadius: 4, barHeight: '70%' } },
            colors,
            xaxis: { categories: labels, labels: { formatter: (v) => Number.isInteger(+v) ? v : '' } },
            dataLabels: { enabled: true, style: { fontWeight: 700 } },
            legend: { show: false },
            grid: { borderColor: '#f1f5f9' },
            tooltip: { y: { formatter: (v) => `${v} responden` } },
        }).render();

        const makePieChart = (elementId, labels, series, colors, type = 'pie') => {
            const el = document.getElementById(elementId);
            if (!el || typeof ApexCharts === 'undefined') {
                return;
            }
            if (type === 'bar') {
                if (!series.length) {
                    el.innerHTML = '<div class="h-full flex items-center justify-center text-sm text-slate-400">Belum ada program yang dipilih</div>';
                    return;
                }
                el.style.height = 'auto';
                return makeBarChart(el, labels, series, colors);
            }
            if (!series.some((v) => v > 0)) {
                el.innerHTML = '<div class="h-full flex items-center justify-center text-sm text-slate-400">Belum ada data</div>';
                return;
            }

            const options = {
                series,
                labels,
                colors,
                chart: {
                    height: 218,
                    width: '100%',
                    type: 'pie',
                },
                stroke: {
                    colors: ['#ffffff'],
                },
                plotOptions: {
                    pie: {
                        dataLabels: {
                            offset: -15,
                        },
                    },
                },
                dataLabels: {
                    enabled: true,
                    formatter(value) {
                        return `${value.toFixed(1)}%`;
                    },
                    style: {
                        fontFamily: 'Manrope, sans-serif',
                        fontWeight: 700,
                    },
                },
                legend: {
                    position: 'bottom',
                    fontFamily: 'Manrope, sans-serif',
                    fontSize: '12px',
                },
            };

            const chart = new ApexCharts(el, options);
            chart.render();
        };

        @foreach ($sections as $section)
            makePieChart(
                '{{ $section['key'] }}',
                @json(array_column($section['data'], 'label')),
                @json(array_column($section['data'], 'total')),
                @json($section['colors']),
                @json($section['chart'] ?? 'pie')
            );
        @endforeach
    </script>
</body>

</html>




