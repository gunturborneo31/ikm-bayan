{{--
    Filter laporan admin: Tahun + Perusahaan (sistem penilaian tahunan, tanpa triwulan).
    Parameter URL lain (kolom jenkel/usia/..., keterangan) tetap dipertahankan.
    Pakai: @include('partials.admin-filter', ['route' => '/rekapTotal'])
--}}
@php
    $filterRoute = $route ?? ('/' . request()->path());
    $keep = request()->except(['Tahun', 'tahun', 'bagian', 'perusahaan', 'tw', 'triwulan', 'Bulan', 'page']);
    $filterYear = \App\Support\SurveyFilter::year();
    $filterPerusahaan = \App\Support\SurveyFilter::selectedPerusahaan();
    // Bangun URL dengan filter aktif; $params menimpa nilai yang sedang dipilih.
    $filterUrl = fn (array $params) => $filterRoute . '?' . http_build_query(array_filter(
        $params + $keep + ['Tahun' => $filterYear, 'perusahaan' => $filterPerusahaan],
        fn ($v) => $v !== null && $v !== ''
    ));
    $filterId = 'af' . substr(md5($filterRoute), 0, 6);
@endphp

<div class="flex flex-row items-center gap-3 flex-wrap">
    {{-- tahun --}}
    <div class="flex flex-row items-center gap-2">
        <label for="{{ $filterId }}-tahun" class="font-bold text-gray-900 text-sm">Tahun</label>
        <select id="{{ $filterId }}-tahun"
            onchange="if (window.showAdminLoading) window.showAdminLoading(); document.location.href = this.value"
            class="bg-white border border-gray-400 text-gray-900 font-bold text-sm text-center rounded-full px-3 py-1">
            @foreach (\App\Support\SurveyFilter::years() as $y)
                {{-- Ganti tahun: rentang tanggal (milik tahun lain) dikosongkan --}}
                <option value="{{ $filterUrl(['Tahun' => $y, 'tanggal_awal' => '', 'tanggal_akhir' => '']) }}" @selected($y === $filterYear)>{{ $y }}</option>
            @endforeach
        </select>
    </div>

    {{-- perusahaan (yang dinilai) --}}
    <div class="flex flex-row items-center gap-2">
        <label for="{{ $filterId }}-perusahaan" class="font-bold text-gray-900 text-sm">Perusahaan</label>
        <select id="{{ $filterId }}-perusahaan"
            onchange="if (window.showAdminLoading) window.showAdminLoading(); document.location.href = this.value"
            class="bg-white border border-gray-400 text-gray-900 font-bold text-sm rounded-full px-3 py-1">
            <option value="{{ $filterUrl(['perusahaan' => '']) }}" @selected($filterPerusahaan === null)>Semua perusahaan</option>
            @foreach (\App\Support\SurveyFilter::perusahaanOptions() as $kode => $label)
                <option value="{{ $filterUrl(['perusahaan' => $kode]) }}" @selected($filterPerusahaan === $kode)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
</div>
