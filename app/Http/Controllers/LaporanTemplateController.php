<?php

namespace App\Http\Controllers;

use App\Services\IkmLaporan;
use App\Services\LaporanTemplate\PenandaLaporan;
use App\Services\LaporanTemplate\TemplateLaporan;
use Illuminate\Http\Request;
use Throwable;

/**
 * Menu "Template Laporan" (admin): unduh/unggah template master Word, riwayat versi,
 * dan kamus penanda beserta contoh nilainya dari data saat ini.
 */
class LaporanTemplateController extends Controller
{
    public function __construct(private TemplateLaporan $template)
    {
    }

    public function index(Request $request, IkmLaporan $laporan, PenandaLaporan $penanda)
    {
        // Contoh nilai penanda = data Laporan IKM dengan filter bawaan (tahun terbaru, semua perusahaan)
        try {
            $contoh = $penanda->isi($laporan->filter(Request::create('/laporan-ikm')));
        } catch (Throwable $e) {
            report($e);
            $contoh = ['teks' => [], 'tabel' => []];
        }

        return view('laporan-template.index', [
            'aktif' => $this->template->aktif(),
            'versi' => $this->template->versi(),
            'periksaAktif' => $this->template->periksa($this->template->pathAktif()),
            'teks' => PenandaLaporan::teks(),
            'tabel' => PenandaLaporan::TABEL,
            'gambar' => PenandaLaporan::GAMBAR,
            'contoh' => $contoh,
        ]);
    }

    /** Unduh template: aktif (default), versi tertentu, atau bawaan. */
    public function unduh(Request $request)
    {
        $file = $request->query('versi');
        if ($file === 'bawaan') {
            return response()->download(base_path(TemplateLaporan::BAWAAN), 'Template Laporan IKM (bawaan).docx');
        }
        if ($file) {
            return response()->download($this->template->pathVersi($file), 'Template Laporan IKM - ' . $file);
        }
        $aktif = $this->template->aktif();

        return response()->download($this->template->pathAktif(), 'Template Laporan IKM' . ($aktif ? ' - ' . $aktif['file'] : ' (bawaan).docx'));
    }

    public function unggah(Request $request)
    {
        $request->validate([
            'template' => ['required', 'file', 'max:15360', 'mimes:docx'],
            'catatan' => ['nullable', 'string', 'max:200'],
        ], [
            'template.required' => 'Pilih file template (.docx).',
            'template.mimes' => 'Template harus file Word .docx.',
            'template.max' => 'Ukuran template maksimal 15 MB.',
        ]);

        $file = $request->file('template');
        $hasil = $this->template->periksa($file->getRealPath());
        if ($hasil['galat']) {
            return back()->with('error', $hasil['galat']);
        }
        if ($hasil['tidak_dikenal']) {
            return back()->with('error', 'Template tidak disimpan. Penanda tidak dikenal: '
                . implode(', ', array_map(fn ($v) => '${' . $v . '}', array_unique($hasil['tidak_dikenal'])))
                . '. Periksa ejaannya di daftar penanda.');
        }

        $info = $this->template->simpan($file->getRealPath(), $file->getClientOriginalName(),
            (string) (session('nama') ?: session('username') ?: 'admin'), $request->input('catatan'));

        return back()->with('success', "Template \"{$info['nama_asli']}\" disimpan dan dipakai ("
            . count(array_unique($hasil['penanda'])) . ' penanda).' . ($hasil['peringatan'] ? ' Peringatan: ' . implode(' ', $hasil['peringatan']) : ''));
    }

    public function aktifkan(Request $request)
    {
        $file = $request->input('versi');
        $this->template->aktifkan($file === 'bawaan' ? null : $file);

        return back()->with('success', $file === 'bawaan' ? 'Template bawaan dipakai kembali.' : "Versi {$file} dipakai.");
    }
}
