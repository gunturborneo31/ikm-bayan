@extends('layouts.index', ['title' => 'Template Laporan'])

@php
    use App\Services\LaporanTemplate\TemplateLaporan;
    $btn = 'no-theme inline-block rounded-lg px-3 py-1.5 text-xs font-bold';
    $btnPrimary = $btn . ' bg-orange-600 text-white hover:bg-orange-700';
    $btnGhost = $btn . ' border border-orange-300 text-orange-800 hover:bg-orange-50';
    $penanda = fn ($n) => '${' . $n . '}';
    $contohTabel = fn ($kunci, $kolom) => $contoh['tabel'][$kunci][0][$kolom] ?? null;
@endphp

@section('content')
<div class="admin-main">
    <div class="w-full rounded-xl p-4 md:p-5 mb-2 border border-orange-200 bg-white space-y-5">
        <div>
            <h2 class="text-lg font-extrabold text-orange-800">Template Laporan (Word)</h2>
            <p class="text-sm text-gray-600">
                Template master laporan IKM. Teks, susunan bab dan tata letak diedit di Microsoft Word; data diisi otomatis dari
                penanda <code class="text-orange-700">{{ $penanda('nama') }}</code> saat laporan diunduh dari menu
                <a href="{{ route('laporan-ikm') }}" class="font-bold text-orange-700 underline">Laporan IKM</a> (mengikuti filter yang dipilih).
                Aplikasi tidak menulis teks pembahasan; bagian tanpa data diisi penyusun di template.
            </p>
        </div>

        @if (session('success'))
            <div class="px-4 py-3 rounded-lg bg-green-100 border border-green-300 text-green-800 font-semibold text-sm">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="px-4 py-3 rounded-lg bg-red-100 border border-red-300 text-red-800 font-semibold text-sm">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="px-4 py-3 rounded-lg bg-red-100 border border-red-300 text-red-800 font-semibold text-sm">{{ $errors->first() }}</div>
        @endif

        {{-- Template aktif --}}
        <section class="rounded-xl bg-orange-50/60 p-4 space-y-3">
            <h3 class="font-extrabold text-gray-900">Template yang dipakai</h3>
            <p class="text-sm">
                @if ($aktif)
                    <b>{{ $aktif['nama_asli'] ?? $aktif['file'] }}</b> — diunggah {{ $aktif['oleh'] ?? '-' }}, {{ TemplateLaporan::waktu($aktif['waktu'] ?? null) }}
                    @if (! empty($aktif['catatan']))<br><span class="text-gray-600">Catatan: {{ $aktif['catatan'] }}</span>@endif
                @else
                    <b>Template bawaan</b> (mengikuti kerangka laporan IKM; bagian berlatar kuning diisi penyusun).
                @endif
                <br><span class="text-xs text-gray-600">{{ count(array_unique($periksaAktif['penanda'])) }} penanda dipakai.</span>
            </p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('laporan-template.unduh') }}" class="{{ $btnPrimary }}">Unduh template untuk diedit</a>
                <a href="{{ route('laporan-ikm.word') }}" class="{{ $btnGhost }}">Coba unduh laporan (filter bawaan)</a>
                <a href="{{ route('laporan-template.unduh', ['versi' => 'bawaan']) }}" class="{{ $btnGhost }}">Unduh template bawaan</a>
            </div>
            <ol class="text-xs text-gray-700 list-decimal pl-5 space-y-0.5">
                <li>Unduh template, buka di Microsoft Word, ubah teks/bab/tata letak sesuai kebutuhan.</li>
                <li>Penanda diketik utuh, mis. <code>{{ $penanda('nilai_ikm') }}</code>. Penanda tabel diletakkan dalam <b>satu baris tabel</b>; baris itu diulang untuk setiap data (penanda kunci baris wajib ada di baris tersebut).</li>
                <li>Grafik: ketik penanda grafik di paragraf sendiri, mis. <code>{{ $penanda('grafik_nrr') }}</code>. Ukuran bisa diatur: <code>{{ $penanda('grafik_nrr:500:300') }}</code> (lebar:tinggi piksel).</li>
                <li>Unggah kembali. Template diperiksa dulu; bila ada penanda salah ketik, template tidak disimpan dan penandanya disebutkan.</li>
            </ol>
        </section>

        {{-- Unggah --}}
        <section class="rounded-xl border border-orange-200 p-4 space-y-2">
            <h3 class="font-extrabold text-gray-900">Unggah template baru</h3>
            <form method="POST" action="{{ route('laporan-template.unggah') }}" enctype="multipart/form-data" class="flex flex-wrap items-end gap-2">
                @csrf
                <label class="text-xs font-bold text-gray-600">File Word (.docx)
                    <input type="file" name="template" accept=".docx" required class="mt-1 block text-sm">
                </label>
                <label class="text-xs font-bold text-gray-600">Catatan perubahan (opsional)
                    <input type="text" name="catatan" maxlength="200" class="mt-1 block w-72 rounded-lg border-orange-200 text-sm px-2 py-1" placeholder="mis. revisi bab rekomendasi">
                </label>
                <button class="{{ $btnPrimary }}">Periksa &amp; pakai</button>
            </form>
        </section>

        {{-- Riwayat versi --}}
        <section class="space-y-2">
            <h3 class="font-extrabold text-gray-900">Riwayat versi</h3>
            <div class="overflow-auto">
                <table class="w-full text-sm">
                    <thead class="bg-orange-50 text-left">
                        <tr><th class="p-2">Versi</th><th class="p-2">Diunggah</th><th class="p-2">Catatan</th><th class="p-2"></th></tr>
                    </thead>
                    <tbody class="divide-y divide-orange-100">
                        <tr>
                            <td class="p-2 font-semibold">Template bawaan</td><td class="p-2 text-gray-500">—</td><td class="p-2 text-gray-500">Mengikuti kerangka laporan</td>
                            <td class="p-2 whitespace-nowrap">
                                @if (! $aktif)<span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-bold text-green-800">Dipakai</span>
                                @else
                                    <form method="POST" action="{{ route('laporan-template.aktifkan') }}" class="inline">@csrf<input type="hidden" name="versi" value="bawaan"><button class="{{ $btnGhost }}">Pakai</button></form>
                                @endif
                            </td>
                        </tr>
                        @foreach ($versi as $v)
                            <tr>
                                <td class="p-2"><b>{{ $v['nama_asli'] }}</b><br><span class="text-xs text-gray-500">{{ $v['file'] }} · {{ number_format($v['ukuran'] / 1024, 0, ',', '.') }} KB</span></td>
                                <td class="p-2 text-xs">{{ $v['oleh'] }}<br>{{ TemplateLaporan::waktu($v['waktu']) }}</td>
                                <td class="p-2 text-xs">{{ $v['catatan'] ?: '-' }}</td>
                                <td class="p-2 whitespace-nowrap space-x-1">
                                    <a href="{{ route('laporan-template.unduh', ['versi' => $v['file']]) }}" class="{{ $btnGhost }}">Unduh</a>
                                    @if ($v['aktif'])<span class="rounded-full bg-green-100 px-2 py-0.5 text-[11px] font-bold text-green-800">Dipakai</span>
                                    @else
                                        <form method="POST" action="{{ route('laporan-template.aktifkan') }}" class="inline">@csrf<input type="hidden" name="versi" value="{{ $v['file'] }}"><button class="{{ $btnGhost }}">Pakai</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Kamus penanda --}}
        <section class="space-y-3">
            <div>
                <h3 class="font-extrabold text-gray-900">Daftar penanda</h3>
                <p class="text-xs text-gray-600">Contoh nilai diambil dari data saat ini (filter bawaan Laporan IKM: tahun terbaru, semua perusahaan & desa).</p>
            </div>

            @foreach ($teks as $grup => $daftar)
                <details class="rounded-lg border border-orange-100" @if ($loop->first) open @endif>
                    <summary class="cursor-pointer px-3 py-2 font-bold text-orange-800 bg-orange-50/60">Teks — {{ $grup }} ({{ count($daftar) }})</summary>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-orange-50">
                            @foreach ($daftar as $nama => $ket)
                                <tr>
                                    <td class="p-2 w-64 font-mono text-xs text-orange-700 select-all">{{ $penanda($nama) }}</td>
                                    <td class="p-2 text-xs">{{ $ket }}</td>
                                    <td class="p-2 text-xs text-gray-500 w-56">{{ \Illuminate\Support\Str::limit($contoh['teks'][$nama] ?? '', 60) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            @endforeach

            @foreach ($tabel as $kunci => $t)
                <details class="rounded-lg border border-orange-100">
                    <summary class="cursor-pointer px-3 py-2 font-bold text-orange-800 bg-orange-50/60">
                        Tabel — {{ $t['judul'] }} <span class="font-normal text-xs text-gray-600">(kunci baris: <code>{{ $penanda($kunci) }}</code>; {{ count($contoh['tabel'][$kunci] ?? []) }} baris data saat ini)</span>
                    </summary>
                    <table class="w-full text-sm">
                        <tbody class="divide-y divide-orange-50">
                            @foreach ($t['kolom'] as $nama => $ket)
                                <tr>
                                    <td class="p-2 w-64 font-mono text-xs text-orange-700 select-all">{{ $penanda($nama) }}@if ($nama === $kunci) <span class="font-sans text-[10px] text-gray-500">(kunci)</span>@endif</td>
                                    <td class="p-2 text-xs">{{ $ket }}</td>
                                    <td class="p-2 text-xs text-gray-500 w-56">{{ \Illuminate\Support\Str::limit((string) $contohTabel($kunci, $nama), 60) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </details>
            @endforeach

            <details class="rounded-lg border border-orange-100">
                <summary class="cursor-pointer px-3 py-2 font-bold text-orange-800 bg-orange-50/60">Grafik ({{ count($gambar) }})</summary>
                <table class="w-full text-sm">
                    <tbody class="divide-y divide-orange-50">
                        @foreach ($gambar as $nama => $ket)
                            <tr><td class="p-2 w-64 font-mono text-xs text-orange-700 select-all">{{ $penanda($nama) }}</td><td class="p-2 text-xs">{{ $ket }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        </section>
    </div>
</div>
@endsection
