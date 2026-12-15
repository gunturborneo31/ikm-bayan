@extends('layouts.index', ['title' => 'Laporan IKM PPM'])

@php
    $f = $r['filter'];
    $fmt = fn ($v, $d = 2) => $v === null ? '-' : number_format($v, $d, ',', '.');
    $pct = fn ($n, $t) => $t ? number_format($n / $t * 100, 1, ',', '.') . '%' : '-';
    $mutuCls = fn ($m) => match ($m['mutu'] ?? null) {
        'A' => 'bg-green-100 text-green-800', 'B' => 'bg-lime-100 text-lime-800',
        'C' => 'bg-amber-100 text-amber-800', 'D' => 'bg-red-100 text-red-800', default => 'bg-gray-100 text-gray-500',
    };
    $card = 'rounded-xl border border-orange-200 bg-white p-4';
    $th = 'px-2 py-1.5 text-left text-[11px] font-black uppercase tracking-wide text-orange-800 bg-orange-50';
    $td = 'px-2 py-1.5 border-t border-orange-100';
@endphp

@section('content')
{{-- Satu kontainer luar seperti halaman admin lain; kartu berada satu tingkat lebih dalam
     agar tidak terkena aturan tema ".admin-main > div > div { background: transparent }". --}}
<div class="admin-main">
<div class="p-3 md:p-4">
<div class="space-y-4">
    {{-- 1. Filter --}}
    <div class="{{ $card }}">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-orange-800">Laporan IKM PPM Bayan Group</h2>
                <p class="text-sm text-gray-600">1 kuesioner = 1 responden × 1 desa × 1 perusahaan. IKM = rata-rata NRR 9 unsur × 25.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ route('laporan-ikm.excel') }}?{{ $qs }}" class="rounded-lg bg-green-700 px-3 py-2 text-xs font-black text-white hover:bg-green-800">Ekspor Excel</a>
                <a href="{{ route('laporan-ikm.pdf') }}?{{ $qs }}" class="rounded-lg bg-red-700 px-3 py-2 text-xs font-black text-white hover:bg-red-800">Ekspor PDF</a>
                @php
                    // Periode & desa dari filter aktif; perusahaan dipilih di menu ini.
                    $wordQs = fn ($kode) => http_build_query(array_filter(array_merge(request()->only(['desa', 'tahun', 'dari', 'sampai']), ['perusahaan' => $kode]), fn ($v) => $v !== null && $v !== ''));
                @endphp
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-lg bg-blue-700 px-3 py-2 text-xs font-black text-white hover:bg-blue-800" title="Laporan lengkap dari template (bisa diedit di Word)">Laporan Word ▾</summary>
                    <div class="absolute right-0 z-20 mt-1 w-72 rounded-lg border border-gray-200 bg-white py-1 text-sm shadow-lg">
                        <p class="px-3 py-1 text-[11px] font-bold uppercase text-gray-500">Pilih laporan yang diunduh</p>
                        <a href="{{ route('laporan-ikm.word') }}?{{ $wordQs(null) }}" class="block px-3 py-2 font-bold text-blue-800 hover:bg-blue-50">Bayan Group (seluruh data)</a>
                        @foreach ($perusahaanOpsi as $kode => $nama)
                            <a href="{{ route('laporan-ikm.word') }}?{{ $wordQs($kode) }}" class="block px-3 py-2 text-gray-800 hover:bg-blue-50">{{ $nama }}</a>
                        @endforeach
                    </div>
                </details>
                @if (\App\Support\Akses::isAdmin())
                    <a href="{{ route('laporan-template.index') }}" class="rounded-lg border border-blue-300 px-3 py-2 text-xs font-bold text-blue-800 hover:bg-blue-50">Atur template</a>
                @endif
            </div>
        </div>

        <form method="GET" id="filterForm" class="mt-3 grid gap-3 md:grid-cols-5 items-end">
            <label class="text-xs font-bold text-gray-700">1a. Perusahaan
                <select name="perusahaan" id="fPerusahaan" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                    <option value="">Semua (Bayan Group)</option>
                    @foreach ($perusahaanOpsi as $kode => $nama)
                        <option value="{{ $kode }}" @selected($f['perusahaan'] === $kode)>{{ $kode }} · {{ $nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-bold text-gray-700">1b. Desa / tempat
                <select name="desa" id="fDesa" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                    <option value="">Semua desa / tempat</option>
                    @foreach ($desaOpsi as $id => $nama)
                        <option value="{{ $id }}" @selected($f['desa'] === $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-bold text-gray-700">1c. Tahun
                <select name="tahun" id="fTahun" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                    <option value="semua" @selected($f['tahun'] === 'semua')>Semua tahun</option>
                    @foreach ($tahunOpsi as $y)
                        <option value="{{ $y }}" @selected($f['tahun'] === $y)>{{ $y }}</option>
                    @endforeach
                    @if ($f['tahun'] === null)
                        <option value="" selected>Pakai rentang tanggal</option>
                    @endif
                </select>
            </label>
            <div class="grid grid-cols-2 gap-2">
                <label class="text-xs font-bold text-gray-700">Dari
                    <input type="date" name="dari" value="{{ $f['dari'] }}" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                </label>
                <label class="text-xs font-bold text-gray-700">Sampai
                    <input type="date" name="sampai" value="{{ $f['sampai'] }}" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                </label>
            </div>
            <div class="flex gap-2">
                <button class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-black text-white hover:bg-orange-700">Terapkan</button>
                <a href="{{ route('laporan-ikm') }}" class="rounded-lg bg-gray-100 px-3 py-2 text-sm font-bold text-gray-700">Reset</a>
            </div>
        </form>
        <p class="mt-2 text-xs text-gray-500">Perusahaan, desa/tempat dan tahun langsung diterapkan saat dipilih; rentang tanggal diterapkan dengan tombol Terapkan dan mengalahkan pilihan tahun. Saat ini:
            <b>{{ $f['perusahaan_nama'] }}</b> · <b>{{ $f['desa_nama'] }}</b> · <b>{{ $f['periode'] }}</b> · <b>{{ number_format($r['jumlah']) }}</b> kuesioner.</p>
    </div>

    {{-- Ringkasan nilai --}}
    <div class="grid gap-3 md:grid-cols-4">
        <div class="rounded-xl bg-orange-600 p-4 text-white">
            <p class="text-[11px] font-black tracking-widest">NILAI IKM</p>
            <p class="mt-1 text-4xl font-black">{{ $fmt($r['ikm']['nilai']) }}</p>
            <p class="text-sm font-bold">{{ $r['ikm']['mutu'] ? 'Mutu ' . $r['ikm']['mutu']['mutu'] . ' · ' . $r['ikm']['mutu']['kinerja'] : 'Belum ada data' }}</p>
        </div>
        <div class="{{ $card }}"><p class="text-[11px] font-black tracking-widest text-orange-700">KUESIONER</p><p class="text-3xl font-black">{{ number_format($r['jumlah']) }}</p><p class="text-xs text-gray-500">responden × desa × perusahaan</p></div>
        <div class="{{ $card }}"><p class="text-[11px] font-black tracking-widest text-orange-700">RATA-RATA NRR</p><p class="text-3xl font-black">{{ $fmt($r['ikm']['rata_nrr'], 3) }}</p><p class="text-xs text-gray-500">skala 1–4</p></div>
        <div class="{{ $card }}"><p class="text-[11px] font-black tracking-widest text-orange-700">TAHU PROGRAM PPM (C1)</p>
            @php $tahu = reset($r['c1']['opsi']); @endphp
            <p class="text-3xl font-black">{{ $tahu && $tahu['persen'] !== null ? $fmt($tahu['persen'], 1) . '%' : '-' }}</p><p class="text-xs text-gray-500">menjawab "{{ array_key_first($r['c1']['opsi']) }}"</p></div>
    </div>

    {{-- 2. Profil responden --}}
    <div class="{{ $card }}">
        <h3 class="font-extrabold text-gray-900">2. Profil Responden (A3–A7)</h3>
        <p class="text-xs text-gray-600 mb-3">{{ number_format($r['profil']['jumlah']) }} responden · usia rata-rata {{ $r['profil']['usia']['rata'] !== null ? $fmt($r['profil']['usia']['rata'], 1) . ' tahun (' . $r['profil']['usia']['min'] . '–' . $r['profil']['usia']['max'] . ')' : '-' }}</p>
        <div class="grid gap-4 md:grid-cols-4">
            @foreach ([
                'A5 Jenis kelamin' => $r['profil']['jenis_kelamin'],
                'A4 Kelompok usia' => $r['profil']['kelompok_usia'],
                'A7 Penerima manfaat' => $r['profil']['penerima_manfaat'],
                'A6 Pekerjaan' => $r['profil']['pekerjaan'],
            ] as $judul => $counts)
                <table class="w-full text-sm self-start">
                    <thead><tr><th class="{{ $th }}">{{ $judul }}</th><th class="{{ $th }} text-right">n</th><th class="{{ $th }} text-right">%</th></tr></thead>
                    <tbody>
                        @forelse ($counts as $label => $n)
                            <tr><td class="{{ $td }}">{{ $label }}</td><td class="{{ $td }} text-right">{{ $n }}</td><td class="{{ $td }} text-right">{{ $pct($n, $r['jumlah']) }}</td></tr>
                        @empty
                            <tr><td class="{{ $td }} text-gray-400" colspan="3">Belum ada data</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endforeach
        </div>
    </div>

    {{-- 3. Program yang diketahui --}}
    <div class="{{ $card }}">
        <h3 class="font-extrabold text-gray-900">3. Program yang Diketahui (A8)</h3>
        <p class="text-xs text-gray-600 mb-3">{{ $r['program']['responden_memilih'] }} responden mencentang minimal satu program; {{ $r['program']['responden_tidak_memilih'] }} tidak mencentang. Persentase dari jumlah kuesioner.</p>
        <div class="grid gap-4 md:grid-cols-3">
            <table class="w-full text-sm self-start">
                <thead><tr><th class="{{ $th }}">Kategori</th><th class="{{ $th }} text-right">n</th><th class="{{ $th }} text-right">%</th></tr></thead>
                <tbody>
                    @forelse ($r['program']['kategori_dipilih'] as $k => $n)
                        <tr><td class="{{ $td }}">{{ $k }}</td><td class="{{ $td }} text-right">{{ $n }}</td><td class="{{ $td }} text-right">{{ $pct($n, $r['jumlah']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="{{ $td }} text-gray-400">Belum ada kategori yang dipilih.</td></tr>
                    @endforelse
                </tbody>
                <caption class="caption-bottom pt-1 text-left text-xs text-gray-500">{{ $r['program']['kategori_catatan'] }}</caption>
            </table>
            <div class="md:col-span-2 max-h-[420px] overflow-auto">
                <table class="w-full text-sm">
                    <thead class="sticky top-0"><tr><th class="{{ $th }}">Rincian program</th><th class="{{ $th }}">Kategori</th><th class="{{ $th }} text-right">n</th><th class="{{ $th }} text-right">%</th></tr></thead>
                    <tbody>
                        @forelse ($r['program']['rincian'] as $x)
                            <tr><td class="{{ $td }}"><span class="text-gray-400 text-xs">{{ $x['id'] }}</span> {{ $x['nama'] }}</td><td class="{{ $td }} text-xs">{{ $x['kategori'] }}</td><td class="{{ $td }} text-right">{{ $x['n'] }}</td><td class="{{ $td }} text-right">{{ $pct($x['n'], $r['jumlah']) }}</td></tr>
                        @empty
                            <tr><td class="{{ $td }} text-gray-400" colspan="4">Belum ada rincian yang dipilih.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    {{-- 4. Nilai IKM --}}
    <div class="{{ $card }}">
        <h3 class="font-extrabold text-gray-900">4. Nilai IKM (B1–B9)</h3>
        <p class="text-xs text-gray-600 mb-3">NRR = rata-rata nilai unsur (4 = opsi pertama … 1 = opsi terakhir). IKM = rata-rata NRR × 25.
            Mutu: @foreach ($r['mutu_tabel'] as $m) <b>{{ $m['mutu'] }}</b> {{ $m['rentang'] }} ({{ $m['kinerja'] }}){{ $loop->last ? '' : ' ·' }} @endforeach</p>
        <div class="overflow-auto">
            <table class="w-full text-sm">
                <thead><tr>
                    <th class="{{ $th }}">Unsur</th>
                    <th class="{{ $th }} text-center">4</th><th class="{{ $th }} text-center">3</th><th class="{{ $th }} text-center">2</th><th class="{{ $th }} text-center">1</th>
                    <th class="{{ $th }} text-right">n</th><th class="{{ $th }} text-right">NRR</th><th class="{{ $th }} text-right">× 25</th><th class="{{ $th }} text-center">Mutu</th>
                </tr></thead>
                <tbody>
                    @foreach ($r['ikm']['unsur'] as $u)
                        <tr>
                            <td class="{{ $td }}"><b>{{ $u['kode'] }}</b> {{ $u['nama'] }}<div class="text-[11px] text-gray-500">{{ $u['teks'] }}</div></td>
                            @foreach ($u['distribusi'] as $d)
                                <td class="{{ $td }} text-center" title="{{ $d['label'] }}">{{ $d['n'] }}<div class="text-[10px] text-gray-400 leading-tight">{{ $d['label'] }}</div></td>
                            @endforeach
                            <td class="{{ $td }} text-right">{{ $u['n'] }}</td>
                            <td class="{{ $td }} text-right font-bold">{{ $fmt($u['nrr'], 3) }}</td>
                            <td class="{{ $td }} text-right">{{ $fmt($u['nilai']) }}</td>
                            <td class="{{ $td }} text-center"><span class="rounded px-2 py-0.5 text-xs font-black {{ $mutuCls($u['mutu']) }}">{{ $u['mutu']['mutu'] ?? '-' }}</span></td>
                        </tr>
                    @endforeach
                    <tr class="bg-orange-50 font-black">
                        <td class="{{ $td }}">IKM</td><td class="{{ $td }}" colspan="4"></td>
                        <td class="{{ $td }} text-right">{{ $r['jumlah'] }}</td>
                        <td class="{{ $td }} text-right">{{ $fmt($r['ikm']['rata_nrr'], 3) }}</td>
                        <td class="{{ $td }} text-right">{{ $fmt($r['ikm']['nilai']) }}</td>
                        <td class="{{ $td }} text-center"><span class="rounded px-2 py-0.5 text-xs {{ $mutuCls($r['ikm']['mutu']) }}">{{ $r['ikm']['mutu']['mutu'] ?? '-' }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h4 class="mt-4 font-extrabold text-gray-900 text-sm">Alasan jawaban negatif per unsur</h4>
        <div class="mt-2 space-y-2">
            @foreach ($r['ikm']['unsur'] as $u)
                <details class="rounded-lg border border-orange-100 p-2" @if (count($u['alasan']) && count($u['alasan']) <= 5) open @endif>
                    <summary class="cursor-pointer text-sm font-bold">{{ $u['kode'] }} {{ $u['nama'] }} <span class="text-gray-500 font-normal">· {{ count($u['alasan']) }} alasan</span></summary>
                    @if ($u['alasan'])
                        <ul class="mt-2 space-y-1 text-sm">
                            @foreach ($u['alasan'] as $a)
                                <li class="border-t border-orange-50 pt-1"><span class="rounded bg-red-50 px-1.5 text-xs font-bold text-red-700">{{ $a['jawaban'] }}</span>
                                    {{ $a['alasan'] }} <span class="text-xs text-gray-500">— {{ $a['nama'] }}, {{ $a['desa'] }}, {{ $a['perusahaan'] }}</span></li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-1 text-xs text-gray-500">Tidak ada jawaban negatif.</p>
                    @endif
                </details>
            @endforeach
        </div>
    </div>

    {{-- 5. Pertanyaan tambahan --}}
    <div class="{{ $card }}">
        <h3 class="font-extrabold text-gray-900">5. Pertanyaan Tambahan (C1)</h3>
        <p class="text-sm text-gray-700 mb-3">{{ $r['c1']['teks'] }}</p>
        <div class="grid gap-4 md:grid-cols-2">
            @foreach ($r['c1']['opsi'] as $nilai => $o)
                <div>
                    <div class="flex items-baseline justify-between rounded-lg bg-orange-50 px-3 py-2">
                        <span class="font-black text-orange-800">{{ $nilai }}</span>
                        <span class="text-sm"><b>{{ $o['n'] }}</b> responden · <b>{{ $o['persen'] !== null ? $fmt($o['persen'], 1) . '%' : '-' }}</b></span>
                    </div>
                    <p class="mt-2 text-xs font-bold text-gray-600">{{ $o['pertanyaan'] }}</p>
                    <ul class="mt-1 max-h-72 overflow-auto space-y-1 text-sm">
                        @forelse ($o['jawaban'] as $j)
                            <li class="border-t border-orange-50 pt-1">{{ $j['isian'] }} <span class="text-xs text-gray-500">— {{ $j['nama'] }}, {{ $j['desa'] }}, {{ $j['perusahaan'] }}</span></li>
                        @empty
                            <li class="text-xs text-gray-400">Belum ada jawaban.</li>
                        @endforelse
                    </ul>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Rekap --}}
    <div class="{{ $card }}">
        <h3 class="font-extrabold text-gray-900">Rekap IKM</h3>
        <p class="text-xs text-gray-600 mb-3">Per desa/tempat per perusahaan, per perusahaan, per desa/tempat, dan Bayan Group (mengikuti filter di atas). Kolom B1–B9 = NRR per unsur.</p>
        @php $g = $r['rekap']['grup']; @endphp
        <div class="mb-4 flex flex-wrap items-center gap-3 rounded-lg bg-orange-50 px-3 py-2 text-sm">
            <b class="text-orange-800">Bayan Group</b> <span>{{ $g['n'] }} kuesioner</span>
            <span>IKM <b>{{ $fmt($g['ikm']) }}</b></span>
            <span class="rounded px-2 py-0.5 text-xs font-black {{ $mutuCls($g['mutu']) }}">{{ $g['mutu'] ? $g['mutu']['mutu'] . ' · ' . $g['mutu']['kinerja'] : '-' }}</span>
        </div>
        @foreach ([
            'Per desa/tempat per perusahaan' => [$r['rekap']['per_desa_perusahaan'], 'Perusahaan · Desa/tempat', fn ($x) => $x['perusahaan_kode'] . ' · ' . $x['desa'], fn ($x) => null],
            'Per perusahaan' => [$r['rekap']['per_perusahaan'], 'Perusahaan', fn ($x) => $x['perusahaan_kode'] . ' · ' . $x['perusahaan'], fn ($x) => null],
            'Per desa/tempat' => [$r['rekap']['per_desa'], 'Desa/tempat', fn ($x) => $x['desa'], fn ($x) => $x['perusahaan']],
        ] as $judul => [$rows, $kolom, $label, $sub])
            <h4 class="mt-3 mb-1 text-sm font-extrabold text-orange-800">{{ $judul }}</h4>
            <div class="overflow-auto {{ $judul === 'Per desa/tempat per perusahaan' ? 'max-h-[460px]' : '' }}">
                <table class="w-full text-sm">
                    <thead class="sticky top-0"><tr>
                        <th class="{{ $th }}">{{ $kolom }}</th>
                        <th class="{{ $th }} text-right">n</th>
                        @foreach (range(1, 9) as $n)<th class="{{ $th }} text-right">B{{ $n }}</th>@endforeach
                        <th class="{{ $th }} text-right">IKM</th><th class="{{ $th }} text-center">Mutu</th>
                    </tr></thead>
                    <tbody>
                        @foreach ($rows as $x)
                            <tr class="{{ $x['n'] ? '' : 'text-gray-400' }}">
                                <td class="{{ $td }}">{{ $label($x) }} @if ($sub($x))<span class="text-xs text-gray-400">({{ $sub($x) }})</span>@endif</td>
                                <td class="{{ $td }} text-right">{{ $x['n'] }}</td>
                                @foreach (range(1, 9) as $n)<td class="{{ $td }} text-right">{{ isset($x['nrr'][$n]) ? $fmt($x['nrr'][$n], 2) : '-' }}</td>@endforeach
                                <td class="{{ $td }} text-right font-bold">{{ $fmt($x['ikm']) }}</td>
                                <td class="{{ $td }} text-center"><span class="rounded px-2 py-0.5 text-xs font-black {{ $mutuCls($x['mutu']) }}">{{ $x['mutu']['mutu'] ?? '-' }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
</div>
</div>
</div>

<script>
    // Desa mengikuti perusahaan terpilih
    (() => {
        const perusahaan = @json($desaPerusahaan);
        const semua = @json($semuaDesa);
        const form = document.getElementById('filterForm');
        const pSel = document.getElementById('fPerusahaan'), dSel = document.getElementById('fDesa');
        pSel.addEventListener('change', () => {
            const p = perusahaan.find((x) => x.kode === pSel.value);
            const list = p ? p.desa : Object.entries(semua).map(([id, nama]) => ({ id, nama }));
            const cur = dSel.value;
            dSel.innerHTML = '<option value="">Semua desa / tempat</option>' + list.map((d) => `<option value="${d.id}">${d.nama}</option>`).join('');
            if (list.some((d) => String(d.id) === cur)) dSel.value = cur;
            form.submit();
        });
        // Desa & tahun langsung diterapkan; memilih tahun mengosongkan rentang tanggal
        dSel.addEventListener('change', () => form.submit());
        document.getElementById('fTahun').addEventListener('change', () => {
            form.dari.value = '';
            form.sampai.value = '';
            form.submit();
        });
    })();
</script>
@endsection
