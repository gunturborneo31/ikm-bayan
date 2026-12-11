@extends('layouts.index', ['title' => 'Data Kuesioner IKM'])

@php
    $th = 'px-2 py-1.5 text-left text-[11px] font-black uppercase tracking-wide text-orange-800 bg-orange-50';
    $td = 'px-2 py-1.5 border-t border-orange-100 align-top';
@endphp

@section('content')
<div class="admin-main">
    <div class="w-full rounded-xl p-4 md:p-5 border border-orange-200 bg-white space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-orange-800">Data Kuesioner IKM</h2>
                <p class="text-sm text-gray-600">{{ $periode }} · {{ number_format($page->total()) }} kuesioner
                    @if ($penginput) · diinput oleh <b>{{ $penginput }}</b> <a href="{{ route('kuesioner.index') }}" class="text-orange-700 font-bold">(tampilkan semua)</a>@endif</p>
            </div>
            <a href="/admin/input-responden" class="rounded-lg bg-orange-600 px-3 py-2 text-xs font-black text-white hover:bg-orange-700">+ Input Kuesioner</a>
        </div>

        @if (session('status'))
            <div class="rounded-lg bg-green-50 px-3 py-2 text-sm font-bold text-green-800">{{ session('status') }}</div>
        @endif

        <form method="GET" class="grid gap-2 md:grid-cols-6 items-end text-xs font-bold text-gray-700">
            @if (request('penginput'))<input type="hidden" name="penginput" value="{{ request('penginput') }}">@endif
            <label>Perusahaan
                <select name="perusahaan" onchange="this.form.desa.value='';this.form.submit()" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                    <option value="">Semua</option>
                    @foreach ($perusahaanOpsi as $kode => $nama)<option value="{{ $kode }}" @selected($filter['perusahaan'] === $kode)>{{ $kode }} · {{ $nama }}</option>@endforeach
                </select>
            </label>
            <label>Desa / tempat
                <select name="desa" onchange="this.form.submit()" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                    <option value="">Semua</option>
                    @foreach ($desaOpsi as $id => $nama)<option value="{{ $id }}" @selected($filter['desa'] === $id)>{{ $nama }}</option>@endforeach
                </select>
            </label>
            <label>Tahun
                <select name="tahun" onchange="this.form.dari.value='';this.form.sampai.value='';this.form.submit()" class="mt-1 w-full rounded-lg border-orange-200 text-sm">
                    <option value="semua" @selected($filter['tahun'] === 'semua')>Semua</option>
                    @foreach ($tahunOpsi as $y)<option value="{{ $y }}" @selected($filter['tahun'] === $y)>{{ $y }}</option>@endforeach
                </select>
            </label>
            <label>Dari <input type="date" name="dari" value="{{ $filter['dari'] }}" class="mt-1 w-full rounded-lg border-orange-200 text-sm"></label>
            <label>Sampai <input type="date" name="sampai" value="{{ $filter['sampai'] }}" class="mt-1 w-full rounded-lg border-orange-200 text-sm"></label>
            <label>Cari nama / pekerjaan (tekan Enter)
                <div class="mt-1 flex gap-1"><input type="search" name="q" value="{{ $cari }}" class="w-full rounded-lg border-orange-200 text-sm">
                <button class="rounded-lg bg-orange-600 px-3 text-white" title="Terapkan semua filter">Terapkan</button></div>
            </label>
        </form>

        <div class="overflow-auto">
            <table class="w-full text-sm">
                <thead><tr>
                    <th class="{{ $th }}">Tanggal</th><th class="{{ $th }}">A1 Perusahaan</th><th class="{{ $th }}">A2 Desa / tempat</th>
                    <th class="{{ $th }}">A3 Responden</th><th class="{{ $th }}">A4–A7</th><th class="{{ $th }} text-right">A8</th>
                    <th class="{{ $th }} text-right">IKM</th><th class="{{ $th }}">C1</th><th class="{{ $th }}">Input</th><th class="{{ $th }}"></th>
                </tr></thead>
                <tbody>
                    @forelse ($rows as $k)
                        <tr>
                            <td class="{{ $td }} whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($k['tanggal'])->format('d-m-Y') }}</td>
                            <td class="{{ $td }}">{{ $k['perusahaan_kode'] }}</td>
                            <td class="{{ $td }}">{{ $k['desa_nama'] }}</td>
                            <td class="{{ $td }} font-bold">{{ $k['nama_responden'] }}</td>
                            <td class="{{ $td }} text-xs">{{ $k['usia'] }} th · {{ $k['jenis_kelamin'] }} · {{ $k['pekerjaan'] }} · PM: {{ $k['penerima_manfaat'] }}</td>
                            <td class="{{ $td }} text-right">{{ count($k['rincian']) }}</td>
                            <td class="{{ $td }} text-right font-bold">{{ $k['ikm'] !== null ? number_format($k['ikm'], 2, ',', '.') : '-' }}</td>
                            <td class="{{ $td }}">{{ $k['c1'] }}</td>
                            <td class="{{ $td }} text-xs text-gray-500">{{ $k['penginput'] }}</td>
                            <td class="{{ $td }}"><a href="{{ route('kuesioner.show', $k['id']) }}" class="font-bold text-orange-700 hover:underline">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td class="{{ $td }} text-gray-500" colspan="10">Belum ada kuesioner untuk filter ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $page->links() }}
        <p class="text-xs text-gray-500">Data penilaian format lama (sebelum kuesioner v2) tetap tersimpan dan bisa dibuka di menu "Data lama".</p>
    </div>
</div>
@endsection
