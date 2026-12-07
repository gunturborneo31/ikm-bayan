<?php

error_reporting(0);

use App\Support\SurveyFilter;

// Filter tahunan: Tahun + Perusahaan (lihat App\Support\SurveyFilter)
// Data kuesioner IKM v2 (ppm_kuesioner); perhitungan sama dengan menu Laporan IKM.
// Filter: ?Tahun=YYYY&perusahaan=KODE (dipakai juga oleh filter di bar atas).
$laporanIkm = app(\App\Services\IkmLaporan::class);
$tahunList = $laporanIkm->tahunList(); // terbaru dulu
$tahunDiminta = (int) request('Tahun');
$tahunAktif = in_array($tahunDiminta, $tahunList, true) ? $tahunDiminta
    : (\Illuminate\Support\Facades\DB::table('ppm_kuesioner')->where('tahun', (int) date('Y'))->exists() ? (int) date('Y') : ($tahunList[0] ?? (int) date('Y')));
$yearOptions = array_reverse($tahunList); // grafik tren: tahun lama -> baru
$perusahaanIkm = \App\Support\IkmMaster::perusahaan();
$kodePerusahaan = strtoupper(trim((string) request('perusahaan')));
$kodePerusahaan = array_key_exists($kodePerusahaan, $perusahaanIkm) ? $kodePerusahaan : null;
$filterIkm = fn ($tahun) => ['perusahaan' => $kodePerusahaan, 'desa' => null, 'tahun' => $tahun, 'dari' => null, 'sampai' => null];

// Tren IKM per tahun
$nilaiSkmTahun = array_map(fn ($y) => (float) ($laporanIkm->ikm($filterIkm($y))['nilai'] ?? 0), $yearOptions);
$nilaiSkm = json_encode($nilaiSkmTahun);

// Nilai IKM, NRR per unsur dan jumlah kuesioner untuk tahun terpilih
$ikmAktif = $laporanIkm->ikm($filterIkm($tahunAktif));
$unsurPelayanan = array_values(array_column($ikmAktif['unsur'], 'nama'));
$nrrPerUnsur = array_map(fn ($u) => (float) ($u['nrr'] ?? 0), array_values($ikmAktif['unsur']));
$nilaiSKM = (float) ($ikmAktif['nilai'] ?? 0);
// Satu kuesioner = satu responden x satu desa x satu perusahaan
$jmlResponden = (int) $laporanIkm->query($filterIkm($tahunAktif))->count();
$perusahaanOptionsIkm = collect($perusahaanIkm)->map(fn ($nama, $kode) => "{$kode} · {$nama}")->all();

$getMutuBySkm = static function (float $value): string {
    if ($value <= 24.99) {
        return 'E';
    }
    if ($value <= 64.99) {
        return 'D';
    }
    if ($value <= 76.6) {
        return 'C';
    }
    if ($value <= 88.3) {
        return 'B';
    }
    return 'A';
};

$getKinerjaBySkm = static function (float $value): string {
    if ($value <= 24.99) {
        return 'SANGAT TIDAK MEMUASKAN';
    }
    if ($value <= 64.99) {
        return 'TIDAK MEMUASKAN';
    }
    if ($value <= 76.6) {
        return 'KURANG MEMUASKAN';
    }
    if ($value <= 88.3) {
        return 'MEMUASKAN';
    }
    return 'SANGAT MEMUASKAN';
};

$getMutuByNrr = static function (float $value) {
    if ($value <= 0.99) {
        return 'E';
    }
    if ($value <= 2.599) {
        return 'D';
    }
    if ($value <= 3.064) {
        return 'C';
    }
    if ($value <= 3.532) {
        return 'B';
    }
    return 'A';
};

// $nrrPerUnsur is already calculated above from aggregation
$kinerjaLabel =  $getKinerjaBySkm((float) $nilaiSKM);
$mutuPelayananLabel = $getMutuBySkm((float) $nilaiSKM);
$getMutuClass = static function (string $mutu): string {
    return match ($mutu) {
        'A' => 'bg-[#26C281]',
        'B' => 'bg-[#3B82F6]',
        'C' => 'bg-[#FACC15]',
        'D' => 'bg-[#FF8800]',
        default => 'bg-[#F43F5E]',
    };
};

$nilaiSkmSeries = $nilaiSkm;
$nilaiSkm = json_encode($nilaiSkm);


?>

<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title>E-SKM PPM Bayan Group - Dashboard</title>
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "secondary": "#885124",
                        "primary-container": "#ff8800",
                        "tertiary-fixed": "#c9e6ff",
                        "primary": "#ff8800",
                        "on-secondary": "#ffffff",
                        "surface-dim": "#d9dadb",
                        "surface-tint": "#ff8800",
                        "on-primary-container": "#613000",
                        "error": "#ba1a1a",
                        "primary-fixed-dim": "#ffb781",
                        "on-secondary-fixed-variant": "#6b3a0e",
                        "surface-container-highest": "#e1e3e4",
                        "background": "#f1f5f9",
                        "tertiary": "#006491",
                        "error-container": "#ffdad6",
                        "outline": "#8a7262",
                        "secondary-fixed-dim": "#ffb781",
                        "on-primary": "#ffffff",
                        "tertiary-fixed-dim": "#8aceff",
                        "on-primary-fixed-variant": "#6f3800",
                        "surface-container": "#e2e8f0",
                        "on-secondary-fixed": "#2f1400",
                        "tertiary-container": "#00b2fd",
                        "surface-container-high": "#cbd5e1",
                        "surface-container-lowest": "#ffffff",
                        "inverse-surface": "#2e3132",
                        "on-error": "#ffffff",
                        "secondary-fixed": "#ffdcc4",
                        "secondary-container": "#ffb781",
                        "on-tertiary-container": "#004160",
                        "inverse-primary": "#ffb781",
                        "on-secondary-container": "#794619",
                        "on-surface": "#191c1d",
                        "on-tertiary-fixed": "#001e2f",
                        "surface-variant": "#e1e3e4",
                        "outline-variant": "#dec1ae",
                        "on-surface-variant": "#574335",
                        "on-background": "#191c1d",
                        "inverse-on-surface": "#f0f1f2",
                        "on-tertiary": "#ffffff",
                        "primary-fixed": "#ffdcc4",
                        "on-primary-fixed": "#2f1400",
                        "surface": "#f1f5f9",
                        "surface-container-low": "#f8fafc",
                        "surface-bright": "#f8fafc",
                        "on-error-container": "#93000a",
                        "on-tertiary-fixed-variant": "#004c6e"
                    },
                    "borderRadius": {
                        "DEFAULT": "1.5rem",
                        "lg": "2rem",
                        "xl": "2.5rem",
                        "full": "9999px"
                    },
                    "fontFamily": {
                        "headline": ["Manrope"],
                        "body": ["Manrope"],
                        "label": ["Manrope"]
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

        ::-webkit-scrollbar {
            width: 4px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 10px;
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }

        .pattern-bg {
            background-color: #ff8800;
            background-image: radial-gradient(circle at 2px 2px, rgba(255, 255, 255, 0.15) 1px, transparent 0);
            background-size: 16px 16px;
        }

        .pattern-bg-light {
            background-image: radial-gradient(circle at 1px 1px, rgba(255, 136, 0, 0.05) 1px, transparent 0);
            background-size: 12px 12px;
        }

@include('partials.filter-ui-styles', ['chipMinWidth' => '136px'])

        /* ─── Responsif ─────────────────────────────────────────
           >= 1280px : dashboard 3 kolom pas satu layar
           768–1279px: 2 kolom, halaman bisa digulir
           < 768px   : 1 kolom (HP) */

        /* Semua layar di bawah 1280px: tinggi kartu mengikuti isi, tidak ada yang terpotong */
        @media (max-width: 1279px) {
            html, body { overflow-x: hidden; overflow-y: auto !important; height: auto !important; }
            main { overflow: visible !important; }

            [class*="h-\[60\%\]"],
            [class*="h-\[320px\]"] { height: auto !important; }
            [class*="h-28"],
            [class*="h-36"] { height: auto !important; }
            [class*="min-h-0"] { min-height: 0 !important; }

            /* Kartu Nilai SKM: tinggi tetap yang wajar */
            .pattern-bg { height: auto !important; min-height: 13rem; padding: 1.5rem !important; }
            .pattern-bg h1 { font-size: clamp(3.5rem, 9vw, 5rem) !important; }

            /* Kinerja & Mutu: tinggi menyesuaikan isi */
            .grid-cols-6 > div { min-height: 6.5rem; }

            /* Legenda & tabel unsur tampil utuh */
            .space-y-3 { overflow: visible !important; }
            tbody tr { min-height: 2.1rem; }

            /* Baris filter (di bawah logo) bisa digeser ke samping bila tidak muat */
            nav > div > div:nth-child(2) {
                -ms-overflow-style: none;
                scrollbar-width: none;
                padding-bottom: 0.35rem;
            }
            nav > div > div:nth-child(2)::-webkit-scrollbar { display: none; }
        }

        /* HP */
        @media (max-width: 767px) {
            main { padding-left: 0.5rem !important; padding-right: 0.5rem !important; padding-bottom: 1.5rem !important; }

            .grid-cols-12 { grid-template-columns: 1fr !important; }
            /* Hanya 3 kolom utama halaman yang ditumpuk; kartu Kinerja (4/6) & Mutu (2/6) tetap berdampingan rata */
            main > div > [class*="col-span-"] { grid-column: span 1 !important; }
            .grid-cols-6 { align-items: stretch; }
            .grid-cols-6 > div { min-height: 6.5rem; }

            /* Nav: logo & tombol tetap satu baris, judul situs disingkat */
            nav > div { gap: 0.25rem; padding-left: 0.25rem; padding-right: 0.25rem; }
            nav > div > div:first-child span { font-size: 0.8rem; line-height: 1.1; }
            nav > div > div:first-child .mx-4 { display: none; }
            nav > div > div:last-child a,
            nav > div > div:last-child button { padding: 0.4rem 0.7rem !important; font-size: 0.68rem !important; }
        }

        /* Laptop lebar tapi layar pendek (mis. 1366x600): jangan dikunci satu layar */
        @media (min-width: 1280px) and (max-height: 700px) {
            body { height: auto !important; overflow: visible !important; }
            main { overflow: visible !important; }
            .pattern-bg { min-height: 14rem; }
        }
    </style>
</head>

{{-- Layout dashboard 1 layar (tanpa scroll) hanya di layar lebar >= 1280px; di bawah itu halaman bisa digulir --}}
<body class="bg-slate-100 text-on-surface min-h-screen flex flex-col xl:h-screen xl:overflow-hidden">
    <div id="loadingOverlay" class="hidden fixed inset-0 z-[999] bg-white/70 backdrop-blur-sm items-center justify-center">
        <div class="bg-white border border-slate-200 shadow-lg rounded-full px-5 py-3 flex items-center gap-2 text-[12px] font-black text-[#FF8800]">
            <span class="material-symbols-outlined animate-spin">progress_activity</span>
            Memuat data...
        </div>
    </div>



@include('partials.top-nav-filters', [
    'routeBase' => '/',
    'selectedYear' => $tahunAktif,
    'yearOptions' => $tahunList,
    'perusahaanOptions' => $perusahaanOptionsIkm,
    'selectedPerusahaan' => $kodePerusahaan,
    'showHomeButton' => false,
    'showAdminButton' => true,
    'enableLoadingNav' => true,
    'extraButtons' => '<a href="https://www.bayan.com.sg/id" target="_blank" rel="noopener noreferrer" class="bg-[#FF8800] text-white px-4 py-2 rounded-full font-extrabold text-xs hover:opacity-90 active:scale-95 duration-200 whitespace-nowrap">Website Resmi Bayan</a>',
    'navClass' => 'shrink-0 bg-white shadow-sm z-50 px-3 md:px-8 py-1 md:py-1.5',
    // Filter pindah ke baris sendiri di bawah logo bila layar < 1280px (agar tidak bertumpuk)
    'containerClass' => 'max-w-full mx-auto flex flex-wrap xl:flex-nowrap items-center justify-between gap-1',
    'filterWrapperClass' => 'flex items-center gap-3 xl:gap-6 order-last xl:order-none w-full xl:w-auto overflow-x-auto no-scrollbar py-1 xl:py-0',
])

    {{-- HP: 1 kolom · tablet/laptop kecil (768–1279px): 2 kolom · layar lebar (>=1280px): 3 kolom satu layar --}}
    <main class="flex-1 flex flex-col p-4 gap-4 px-4 md:px-8 w-full xl:overflow-hidden">
        <div class="flex-1 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12 px-0 xl:px-6 2xl:px-12 gap-4 2xl:gap-5 xl:min-h-0">
            {{-- #kolom1 --}}
            <div class="md:col-span-1 xl:col-span-4 flex flex-col gap-4 overflow-visible">
                <div class="pattern-bg card-elevated p-8 flex flex-col items-center justify-center text-center h-[60%] xl:h-auto xl:flex-1 xl:min-h-0 relative overflow-hidden rounded-[1vw]">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full -mr-24 -mt-24 blur-3xl"></div>
                    <div class="absolute bottom-0 left-0 w-48 h-48 bg-black/5 rounded-full -ml-16 -mb-16 blur-2xl"></div>
                    <span class="material-symbols-outlined text-white/20 text-7xl absolute top-6 left-6 pointer-events-none" style='font-variation-settings: "FILL" 1;'>analytics</span>
                    <span class="relative z-10 text-white drop-shadow-xl font-extrabold uppercase tracking-[0.2em] mb-4 drop-shadow-sm text-sm xl:text-base 2xl:text-xl">NILAI IKM</span>
                    <h1 class="relative z-10 font-black text-white drop-shadow-md text-[80px] xl:text-[clamp(5rem,7vw,9rem)] leading-none">
                        {{ number_format($nilaiSKM, 2, ',', '.') }}
                    </h1>
                </div>

                <div class="grid grid-cols-6 gap-4 h-28 2xl:h-36 shrink-0">
                    <div class="bg-white pattern-bg-light col-span-4 card-elevated p-4 flex flex-col  relative border border-slate-100 rounded-[1vw] overflow-hidden">
                        <div class="flex justify-between items-start">
                            <p class="font-black text-gray-800 uppercase text-[10px] xl:text-xs 2xl:text-sm">KINERJA</p>
                            <span class="material-symbols-outlined text-gray-80 text-sm ">speed</span>
                        </div>
                        <p class="font-black text-[#FF8800] leading-tight uppercase text-base sm:text-lg xl:text-xl 2xl:text-3xl text-center my-auto break-words">{{ $kinerjaLabel }}</p>
                    </div>

                    <div class="bg-white pattern-bg-light col-span-2 card-elevated p-4 flex flex-col  relative border border-slate-100 rounded-[1vw] overflow-hidden items-center">
                        <div class="flex justify-between items-start w-full">
                            <p class="font-black text-gray-800 uppercase text-[10px] xl:text-xs 2xl:text-sm">MUTU</p>
                            <span class="material-symbols-outlined text-gray-80 text-sm ">verified</span>
                        </div>
                        <p class="font-black text-on-surface text-5xl 2xl:text-6xl my-auto">{{ $mutuPelayananLabel }}</p>
                    </div>
                </div>

                <div class="flex flex-col gap-3 shrink-0">
                    <a class="js-nav" href="/dashboard?{{ \App\Support\SurveyFilter::queryString() }}">
                        <button class="w-full bg-white hover:bg-[#ffd6aa] transition-all py-3 2xl:py-4 rounded-[1vw] flex items-center justify-center gap-2 text-xs 2xl:text-sm font-black text-[#FF8800] border border-2 border-[#ffab4c]">
                            <span class="material-symbols-outlined text-xl">group</span>
                            INFO RESPONDEN
                        </button>
                    </a>
                    <a class="js-nav" href="/skm#awal">
                        <button class="w-full bg-[#FF8800] text-white py-4 2xl:py-5 rounded-[1vw] flex items-center justify-center gap-3 font-black text-sm 2xl:text-lg shadow-lg hover:opacity-95 active:scale-95 transition-all group">
                            <span class="material-symbols-outlined text-xl" style='font-variation-settings: "FILL" 1;'>description</span>
                            MULAI SURVEI
                        </button>
                    </a>
                </div>
            </div>

            {{-- #kolom2 (di tablet tampil di bawah, selebar 2 kolom) --}}
            <div class="md:col-span-2 md:order-last xl:order-none xl:col-span-5 flex flex-col gap-4 xl:min-h-0">
                <div class="bg-white card-elevated p-5 flex flex-col border border-slate-100 xl:min-h-0 rounded-[1vw] xl:flex-1">
                    <div class="flex justify-between items-center mb-4 shrink-0">
                        <h2 class="text-xs xl:text-sm 2xl:text-base font-black uppercase tracking-tight">Tren IKM Tahunan</h2>
                        <div class="flex items-center gap-2 text-[10px] 2xl:text-xs font-black text-on-surface-variant bg-slate-50 px-3 py-1 rounded-full">
                            <span class="w-2 h-2 rounded-full bg-[#FF8800]"></span> INDEKS
                        </div>
                    </div>

                    <div id="yearlyBars" class="flex items-end justify-center gap-4 px-1 pb-1 w-full h-44 xl:h-auto xl:flex-1 xl:min-h-0"></div>
                </div>

                <div class="bg-white card-elevated overflow-visible flex flex-col xl:h-[320px] 2xl:h-[420px] h-auto border border-slate-100 rounded-[1vw] shrink-0">
                    <div class="h-full overflow-hidden flex flex-col">
                        <table class="w-full text-left h-full flex flex-col">
                            <thead class="shrink-0">
                                <tr class="bg-[#FF8800] flex items-center">
                                    <th class="w-12 text-[12px] 2xl:text-sm font-black uppercase tracking-wider px-2 py-1.5 text-white border-none text-center">No</th>
                                    <th class="flex-1 text-[12px] 2xl:text-sm font-black uppercase tracking-wider px-4 py-0.5 text-white border-none">Unsur Pelayanan</th>
                                    <th class="w-20 text-[12px] 2xl:text-sm font-black uppercase tracking-wider px-2 py-0.5 text-white border-none text-center">Nilai</th>
                                    <th class="w-16 text-[12px] 2xl:text-sm font-black uppercase tracking-wider text-center px-2 py-0.5 text-white border-none">Mutu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-50 flex flex-col flex-1">
                                @foreach ($unsurPelayanan as $i => $unsur)
                                    @php
                                        $nilaiUnsur = $nrrPerUnsur[$i] ?? 0;
                                        $mutuUnsur = $getMutuByNrr((float) $nilaiUnsur);
                                    @endphp
                                    <tr class="hover:bg-slate-50 transition-colors flex-1 flex items-center">
                                        <td class="w-12 text-center text-xs 2xl:text-[15px] font-black px-2">{{ $i + 1 }}</td>
                                        <td class="flex-1 px-4 py-0.5 text-xs xl:text-[13px] 2xl:text-[15px] font-medium leading-tight">{{ $unsur }}</td>
                                        <td class="w-20 px-2 py-0.5 text-xs xl:text-[13px] 2xl:text-[15px] font-black text-center">{{ number_format($nilaiUnsur, 3, ',', '.') }}</td>
                                        <td class="w-16 px-2 py-0.5 text-center flex items-center justify-center">
                                            <span class="{{ $getMutuClass($mutuUnsur) }} text-white w-5 h-5 2xl:w-6 2xl:h-6 inline-flex items-center justify-center rounded-md text-[10px] 2xl:text-xs font-black shadow-sm">
                                                {{ $mutuUnsur }}
                                            </span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            {{-- #kolom3 --}}
            <div class="md:col-span-1 xl:col-span-3 flex flex-col gap-4 xl:min-h-0">
                <div class="p-6 card-elevated relative overflow-hidden bg-white xl:h-36 2xl:h-44 h-auto py-5 shrink-0 flex flex-col justify-center border border-slate-100 rounded-[1vw]">
                    <div class="absolute -right-8 -top-8 w-48 h-48 bg-white rounded-full blur-3xl"></div>
                    <div class="relative z-10">
                        <div class="flex w-full justify-between items-end mb-3">
                            <p class="font-black uppercase tracking-[0.2em] text-gray-80 text-[12px] 2xl:text-sm">TOTAL RESPONDEN</p>
                        
                            <span class="material-symbols-outlined text-gray-80 text-xl" style='font-variation-settings: "FILL" 1;'>groups</span>
                        </div>
                        <div class="flex items-center gap-5">
                            <h3 class="text-6xl 2xl:text-7xl font-black text-center text-[#FF8800]">{{ number_format($jmlResponden, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white card-elevated p-4 flex flex-col flex-1 border border-slate-100 min-h-0 rounded-[1vw]">
                    <h2 class="text-[11px] xl:text-xs 2xl:text-sm font-black mb-3 shrink-0 uppercase tracking-tight">Legenda</h2>
                    <div class="flex-1 space-y-3 xl:space-y-0 xl:flex xl:flex-col xl:justify-around overflow-hidden pl-3 py-2">
                        <div class="flex items-center gap-4 group">
                            <div class="w-8 h-8 xl:w-10 xl:h-10 2xl:w-11 2xl:h-11 shrink-0 rounded-[1vw] bg-[#26C281] flex items-center justify-center text-white text-xs xl:text-sm 2xl:text-base font-black shadow-sm group-hover:scale-110 transition-transform">A</div>
                            <div class="flex-1">
                                <p class="text-[11px] xl:text-[15px] 2xl:text-base font-black text-on-surface">Sangat Memuaskan</p>
                                <p class="text-[9px] xl:text-xs 2xl:text-[13px] text-on-surface-variant font-bold opacity-70 uppercase tracking-tighter">88,31 - 100,00</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 group">
                            <div class="w-8 h-8 xl:w-10 xl:h-10 2xl:w-11 2xl:h-11 shrink-0 rounded-[1vw] bg-[#3B82F6] flex items-center justify-center text-white text-xs xl:text-sm 2xl:text-base font-black shadow-sm group-hover:scale-110 transition-transform">B</div>
                            <div class="flex-1">
                                <p class="text-[11px] xl:text-[15px] 2xl:text-base font-black text-on-surface">Memuaskan</p>
                                <p class="text-[9px] xl:text-xs 2xl:text-[13px] text-on-surface-variant font-bold opacity-70 uppercase tracking-tighter">76,61 - 88,30</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 group">
                            <div class="w-8 h-8 xl:w-10 xl:h-10 2xl:w-11 2xl:h-11 shrink-0 rounded-[1vw] bg-[#FACC15] flex items-center justify-center text-white text-xs xl:text-sm 2xl:text-base font-black shadow-sm group-hover:scale-110 transition-transform">C</div>
                            <div class="flex-1">
                                <p class="text-[11px] xl:text-[15px] 2xl:text-base font-black text-on-surface">Kurang Memuaskan</p>
                                <p class="text-[9px] xl:text-xs 2xl:text-[13px] text-on-surface-variant font-bold opacity-70 uppercase tracking-tighter">65,00 - 76,60</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 group">
                            <div class="w-8 h-8 xl:w-10 xl:h-10 2xl:w-11 2xl:h-11 shrink-0 rounded-[1vw] bg-[#FF8800] flex items-center justify-center text-white text-xs xl:text-sm 2xl:text-base font-black shadow-sm group-hover:scale-110 transition-transform">D</div>
                            <div class="flex-1">
                                <p class="text-[11px] xl:text-[15px] 2xl:text-base font-black text-on-surface">Tidak Memuaskan</p>
                                <p class="text-[9px] xl:text-xs 2xl:text-[13px] text-on-surface-variant font-bold opacity-70 uppercase tracking-tighter">25,00 - 64,99</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 group opacity-40">
                            <div class="w-8 h-8 xl:w-10 xl:h-10 2xl:w-11 2xl:h-11 shrink-0 rounded-[1vw] bg-[#F43F5E] flex items-center justify-center text-white text-xs xl:text-sm 2xl:text-base font-black shadow-sm group-hover:scale-110 transition-transform">E</div>
                            <div class="flex-1">
                                <p class="text-[11px] xl:text-[15px] 2xl:text-base font-black text-on-surface">Gagal</p>
                                <p class="text-[9px] xl:text-xs 2xl:text-[13px] text-on-surface-variant font-bold opacity-70 uppercase tracking-tighter">0.00 - 24,99</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>


@include('partials.filter-ui-script', [
    'enableLoadingOverlay' => true,
    'loadingOverlaySelector' => '#loadingOverlay',
    'loadingNavSelector' => '.js-nav',
])

<script>
    const data = @json($nilaiSkmTahun ?? []);
    const tahun = @json($yearOptions);
    const barsContainer = document.getElementById('yearlyBars');
    const safeData = Array.isArray(data) ? data : [];

    if (barsContainer) barsContainer.innerHTML = '';

    // Tinggi batang = persentase dari tinggi area grafik (nilai 0-100), bukan piksel tetap
    for (let i = 0; i < tahun.length; i++) {
        const value = Number(safeData[i] ?? 0);
        const persen = Math.max(Math.min(value, 100), 0);
        const formattedValue = value.toLocaleString('id-ID', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        const wrapper = document.createElement('div');
        wrapper.className = 'flex flex-col items-center justify-end h-full flex-1 min-w-0 max-w-[9rem]';

        const valueLabel = document.createElement('div');
        valueLabel.className = 'text-[12px] xl:text-sm 2xl:text-lg font-black text-[#FF8800] mb-1 truncate shrink-0';
        valueLabel.innerText = formattedValue;

        // Area batang mengisi sisa tinggi; batang di dalamnya setinggi nilai (%)
        const track = document.createElement('div');
        track.className = 'w-full flex-1 min-h-0 flex items-end justify-center';
        const bar = document.createElement('div');
        bar.className = 'w-3/5 max-w-[5rem] min-w-[1.5rem] rounded-t-lg bg-[#FF8800] shadow-md transition-all';
        bar.style.height = Math.max(persen, 2) + '%';
        bar.title = formattedValue;
        track.appendChild(bar);

        const yearLabel = document.createElement('div');
        yearLabel.className = 'text-[11px] xl:text-xs 2xl:text-base font-black text-center truncate mt-1.5 shrink-0';
        yearLabel.innerText = tahun[i];

        wrapper.appendChild(valueLabel);
        wrapper.appendChild(track);
        wrapper.appendChild(yearLabel);
        barsContainer.appendChild(wrapper);
    }
</script>

</body>

</html>








