@php
    $f = $r['filter'];
    $fmt = fn ($v, $d = 2) => $v === null ? '-' : number_format($v, $d, ',', '.');
    $pct = fn ($n, $t) => $t ? number_format($n / $t * 100, 1, ',', '.') . '%' : '-';
@endphp
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Laporan IKM PPM Bayan Group</title>
<style>
    @page { margin: 22mm 16mm 18mm; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9.5px; color: #1f2937; }
    h1 { font-size: 15px; color: #c2410c; margin: 0 0 2px; }
    h2 { font-size: 11.5px; color: #fff; background: #ea580c; padding: 4px 6px; margin: 14px 0 6px; }
    h3 { font-size: 10px; color: #9a3412; margin: 8px 0 3px; }
    .muted { color: #6b7280; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    th { background: #fff7ed; color: #9a3412; font-weight: bold; text-align: left; padding: 3px 4px; border-bottom: 1px solid #fdba74; }
    td { padding: 2.5px 4px; border-bottom: 0.5px solid #fde4cc; vertical-align: top; }
    .r { text-align: right; } .c { text-align: center; }
    .b { font-weight: bold; }
    .total td { background: #fff7ed; font-weight: bold; }
    .kv td:first-child { width: 32%; font-weight: bold; }
    .big { font-size: 20px; font-weight: bold; color: #c2410c; }
    .grid { width: 100%; } .grid td { border: 0; padding: 0 6px 0 0; width: 25%; }
    .page-break { page-break-before: always; }
</style>
</head>
<body>
    <h1>LAPORAN INDEKS KEPUASAN MASYARAKAT (IKM) PPM BAYAN GROUP</h1>
    <div class="muted">Dibuat {{ $r['dibuat'] }} · 1 kuesioner = 1 responden × 1 desa × 1 perusahaan</div>

    {{-- 1. Filter --}}
    <h2>1. Filter</h2>
    <table class="kv">
        <tr><td>Perusahaan</td><td>{{ $f['perusahaan_nama'] }}</td></tr>
        <tr><td>Desa / tempat</td><td>{{ $f['desa_nama'] }}</td></tr>
        <tr><td>Periode</td><td>{{ $f['periode'] }}</td></tr>
        <tr><td>Jumlah kuesioner</td><td>{{ number_format($r['jumlah']) }}</td></tr>
        <tr><td>Nilai IKM</td><td><span class="big">{{ $fmt($r['ikm']['nilai']) }}</span>
            {{ $r['ikm']['mutu'] ? ' Mutu ' . $r['ikm']['mutu']['mutu'] . ' (' . $r['ikm']['mutu']['kinerja'] . ')' : '' }}</td></tr>
    </table>

    {{-- 2. Profil --}}
    <h2>2. Profil Responden (A3–A7)</h2>
    <div class="muted">{{ number_format($r['profil']['jumlah']) }} responden · usia rata-rata {{ $r['profil']['usia']['rata'] !== null ? $fmt($r['profil']['usia']['rata'], 1) . ' tahun (' . $r['profil']['usia']['min'] . '–' . $r['profil']['usia']['max'] . ')' : '-' }}</div>
    <table class="grid"><tr>
        @foreach (['A5 Jenis kelamin' => $r['profil']['jenis_kelamin'], 'A4 Kelompok usia' => $r['profil']['kelompok_usia'], 'A7 Penerima manfaat' => $r['profil']['penerima_manfaat'], 'A6 Pekerjaan' => $r['profil']['pekerjaan']] as $judul => $counts)
            <td>
                <table>
                    <tr><th>{{ $judul }}</th><th class="r">n</th><th class="r">%</th></tr>
                    @forelse ($counts as $label => $n)
                        <tr><td>{{ $label }}</td><td class="r">{{ $n }}</td><td class="r">{{ $pct($n, $r['jumlah']) }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="muted">-</td></tr>
                    @endforelse
                </table>
            </td>
        @endforeach
    </tr></table>

    {{-- 3. Program --}}
    <h2>3. Program yang Diketahui (A8)</h2>
    <div class="muted">{{ $r['program']['responden_memilih'] }} responden mencentang minimal satu program; {{ $r['program']['responden_tidak_memilih'] }} tidak mencentang.</div>
    <h3>Per kategori</h3>
    <table>
        <tr><th>Kategori</th><th class="r">Jumlah</th><th class="r">%</th></tr>
        @forelse ($r['program']['kategori_dipilih'] as $k => $n)
            <tr><td>{{ $k }}</td><td class="r">{{ $n }}</td><td class="r">{{ $pct($n, $r['jumlah']) }}</td></tr>
        @empty
            <tr><td colspan="3" class="muted">Belum ada kategori yang dipilih.</td></tr>
        @endforelse
    </table>
    <div class="muted">{{ $r['program']['kategori_catatan'] }}</div>
    <h3>Per rincian program</h3>
    <table>
        <tr><th>Rincian program</th><th>Kategori</th><th class="r">Jumlah</th><th class="r">%</th></tr>
        @forelse ($r['program']['rincian'] as $x)
            <tr><td>{{ $x['id'] }} {{ $x['nama'] }}</td><td>{{ $x['kategori'] }}</td><td class="r">{{ $x['n'] }}</td><td class="r">{{ $pct($x['n'], $r['jumlah']) }}</td></tr>
        @empty
            <tr><td colspan="4" class="muted">Belum ada rincian yang dipilih.</td></tr>
        @endforelse
    </table>

    {{-- 4. IKM --}}
    <h2>4. Nilai IKM (B1–B9)</h2>
    <div class="muted">NRR = rata-rata nilai unsur (4..1). IKM = rata-rata NRR × 25.
        Mutu: @foreach ($r['mutu_tabel'] as $m){{ $m['mutu'] }} {{ $m['rentang'] }} ({{ $m['kinerja'] }}){{ $loop->last ? '' : '; ' }}@endforeach</div>
    <table>
        <tr><th>Unsur</th><th class="c">4</th><th class="c">3</th><th class="c">2</th><th class="c">1</th><th class="r">n</th><th class="r">NRR</th><th class="r">× 25</th><th class="c">Mutu</th></tr>
        @foreach ($r['ikm']['unsur'] as $u)
            <tr>
                <td><span class="b">{{ $u['kode'] }}</span> {{ $u['nama'] }}</td>
                @foreach ($u['distribusi'] as $d)<td class="c">{{ $d['n'] }}</td>@endforeach
                <td class="r">{{ $u['n'] }}</td><td class="r b">{{ $fmt($u['nrr'], 3) }}</td><td class="r">{{ $fmt($u['nilai']) }}</td><td class="c">{{ $u['mutu']['mutu'] ?? '-' }}</td>
            </tr>
        @endforeach
        <tr class="total"><td>IKM</td><td colspan="4"></td><td class="r">{{ $r['jumlah'] }}</td><td class="r">{{ $fmt($r['ikm']['rata_nrr'], 3) }}</td><td class="r">{{ $fmt($r['ikm']['nilai']) }}</td><td class="c">{{ $r['ikm']['mutu']['mutu'] ?? '-' }}</td></tr>
    </table>
    <h3>Alasan jawaban negatif per unsur</h3>
    @foreach ($r['ikm']['unsur'] as $u)
        <div class="b" style="margin-top:4px">{{ $u['kode'] }} {{ $u['nama'] }} ({{ count($u['alasan']) }} alasan)</div>
        @if ($u['alasan'])
            <table>
                @foreach ($u['alasan'] as $a)
                    <tr><td style="width:22%">{{ $a['jawaban'] }}</td><td>{{ $a['alasan'] }}</td><td style="width:28%" class="muted">{{ $a['nama'] }}, {{ $a['desa'] }}, {{ $a['perusahaan'] }}</td></tr>
                @endforeach
            </table>
        @else
            <div class="muted">Tidak ada jawaban negatif.</div>
        @endif
    @endforeach

    {{-- 5. C1 --}}
    <h2>5. Pertanyaan Tambahan (C1)</h2>
    <div>{{ $r['c1']['teks'] }}</div>
    <table>
        <tr><th>Jawaban</th><th class="r">Jumlah</th><th class="r">%</th></tr>
        @foreach ($r['c1']['opsi'] as $nilai => $o)
            <tr><td>{{ $nilai }}</td><td class="r">{{ $o['n'] }}</td><td class="r">{{ $o['persen'] !== null ? $fmt($o['persen'], 1) . '%' : '-' }}</td></tr>
        @endforeach
    </table>
    @foreach ($r['c1']['opsi'] as $nilai => $o)
        <h3>{{ $nilai }} — {{ $o['pertanyaan'] }}</h3>
        <table>
            @forelse ($o['jawaban'] as $j)
                <tr><td>{{ $j['isian'] }}</td><td style="width:30%" class="muted">{{ $j['nama'] }}, {{ $j['desa'] }}, {{ $j['perusahaan'] }}</td></tr>
            @empty
                <tr><td class="muted">Belum ada jawaban.</td></tr>
            @endforelse
        </table>
    @endforeach

    {{-- Rekap --}}
    <h2 class="page-break">Rekap IKM</h2>
    <div class="muted">Kolom B1–B9 = NRR per unsur.</div>
    @foreach ([
        'Per desa/tempat per perusahaan' => [$r['rekap']['per_desa_perusahaan'], fn ($x) => $x['perusahaan_kode'] . ' · ' . $x['desa']],
        'Per perusahaan' => [$r['rekap']['per_perusahaan'], fn ($x) => $x['perusahaan_kode'] . ' · ' . $x['perusahaan']],
        'Per desa/tempat' => [$r['rekap']['per_desa'], fn ($x) => $x['desa'] . ' (' . $x['perusahaan'] . ')'],
        'Bayan Group' => [[$r['rekap']['grup']], fn ($x) => 'Bayan Group'],
    ] as $judul => [$rows, $label])
        <h3>{{ $judul }}</h3>
        <table>
            <tr><th></th><th class="r">n</th>@foreach (range(1, 9) as $n)<th class="r">B{{ $n }}</th>@endforeach<th class="r">IKM</th><th class="c">Mutu</th></tr>
            @foreach ($rows as $x)
                <tr>
                    <td>{{ $label($x) }}</td><td class="r">{{ $x['n'] }}</td>
                    @foreach (range(1, 9) as $n)<td class="r">{{ isset($x['nrr'][$n]) ? $fmt($x['nrr'][$n], 2) : '-' }}</td>@endforeach
                    <td class="r b">{{ $fmt($x['ikm']) }}</td><td class="c">{{ $x['mutu']['mutu'] ?? '-' }}</td>
                </tr>
            @endforeach
        </table>
    @endforeach
</body>
</html>
