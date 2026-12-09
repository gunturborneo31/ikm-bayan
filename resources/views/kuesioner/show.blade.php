@extends('layouts.index', ['title' => 'Detail Kuesioner IKM'])

@php
    $row = 'grid grid-cols-[150px_1fr] gap-2 border-t border-orange-100 py-1.5 text-sm';
    $a = $pertanyaan['a'];
@endphp

@section('content')
<div class="admin-main">
    <div class="w-full rounded-xl p-4 md:p-5 border border-orange-200 bg-white space-y-4 max-w-4xl">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('kuesioner.index') }}" class="text-xs font-bold text-orange-700">← Kembali</a>
                <h2 class="text-lg font-extrabold text-orange-800">{{ $k['nama_responden'] }}</h2>
                <p class="text-sm text-gray-600">{{ $konteks }} · {{ \Illuminate\Support\Carbon::parse($k['tanggal'])->format('d-m-Y') }} · {{ $k['penginput'] }}</p>
            </div>
            <div class="text-right">
                <p class="text-[11px] font-black tracking-widest text-orange-700">IKM KUESIONER</p>
                <p class="text-3xl font-black">{{ $k['ikm'] !== null ? number_format($k['ikm'], 2, ',', '.') : '-' }}</p>
            </div>
        </div>

        <section>
            <h3 class="font-extrabold text-orange-800 text-sm mb-1">A. {{ $pertanyaan['judul']['A'] }}</h3>
            <div class="{{ $row }}"><span class="font-bold">A1 {{ $a['perusahaan']['label'] }}</span><span>{{ $k['perusahaan_kode'] }} · {{ $k['perusahaan_nama'] }}</span></div>
            <div class="{{ $row }}"><span class="font-bold">A2 {{ $a['desa']['label'] }}</span><span>{{ $k['desa_nama'] }}</span></div>
            <div class="{{ $row }}"><span class="font-bold">A3 {{ $a['nama']['label'] }}</span><span>{{ $k['nama_responden'] }}</span></div>
            <div class="{{ $row }}"><span class="font-bold">A4 {{ $a['usia']['label'] }}</span><span>{{ $k['usia'] }} tahun</span></div>
            <div class="{{ $row }}"><span class="font-bold">A5 {{ $a['jenis_kelamin']['label'] }}</span><span>{{ $k['jenis_kelamin'] }}</span></div>
            <div class="{{ $row }}"><span class="font-bold">A6 {{ $a['pekerjaan']['label'] }}</span><span>{{ $k['pekerjaan'] }}</span></div>
            <div class="{{ $row }}"><span class="font-bold">A7 {{ $a['penerima_manfaat']['label'] }}</span><span>{{ $k['penerima_manfaat'] }}</span></div>
            <div class="{{ $row }}"><span class="font-bold">A8 Program diketahui</span>
                <span>
                    @forelse (collect($k['program'])->groupBy('kategori_nama') as $kategori => $items)
                        <div><b>{{ $kategori }}</b>:
                            {{ $items->pluck('rincian')->filter()->implode('; ') ?: '(kategori saja, tanpa rincian)' }}</div>
                    @empty
                        <span class="text-gray-500">Tidak ada yang dicentang.</span>
                    @endforelse
                </span>
            </div>
        </section>

        <section>
            <h3 class="font-extrabold text-orange-800 text-sm mb-1">B. {{ $pertanyaan['judul']['B'] }}</h3>
            @foreach ($unsur as $no => $u)
                <div class="border-t border-orange-100 py-2 text-sm">
                    <div><b>{{ $u['kode'] }}</b> {{ $u['teks'] }}</div>
                    <div class="mt-1"><span class="rounded bg-orange-50 px-2 py-0.5 font-bold text-orange-800">{{ $k["b{$no}_jawaban"] ?? '-' }}</span>
                        <span class="text-xs text-gray-500">nilai {{ $k["b{$no}"] ?? '-' }}</span></div>
                    @if (! empty($k["b{$no}_alasan"]))
                        <div class="mt-1 text-gray-700"><span class="text-xs font-bold text-red-700">Alasan:</span> {{ $k["b{$no}_alasan"] }}</div>
                    @endif
                </div>
            @endforeach
        </section>

        <section>
            <h3 class="font-extrabold text-orange-800 text-sm mb-1">C. {{ $pertanyaan['judul']['C'] }}</h3>
            <div class="{{ $row }}"><span class="font-bold">C1</span><span>{{ $pertanyaan['c1']['teks'] }} <b>{{ $k['c1'] }}</b></span></div>
            <div class="{{ $row }}"><span class="font-bold">{{ $pertanyaan['c1']['opsi'][$k['c1']]['label'] ?? 'Isian' }}</span><span>{{ $k['c1_isian'] }}</span></div>
        </section>

        @if (\App\Support\Akses::isAdmin())
            <form method="POST" action="{{ route('kuesioner.destroy', $k['id']) }}" onsubmit="return confirm('Hapus kuesioner ini?')">
                @csrf @method('DELETE')
                <button class="rounded-lg bg-red-50 px-3 py-2 text-xs font-black text-red-700 hover:bg-red-100">Hapus kuesioner</button>
            </form>
        @endif
    </div>
</div>
@endsection
