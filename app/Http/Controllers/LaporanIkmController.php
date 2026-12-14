<?php

namespace App\Http\Controllers;

use App\Exports\LaporanIkmExcel;
use App\Services\IkmLaporan;
use App\Support\IkmMaster;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;

/**
 * Laporan IKM PPM (kuesioner v2): halaman, ekspor Excel, PDF, dan laporan Word dari template.
 * Ketiganya memakai data yang sama dari IkmLaporan dengan urutan yang sama.
 */
class LaporanIkmController extends Controller
{
    public function __construct(private IkmLaporan $laporan)
    {
    }

    public function index(Request $request)
    {
        $filter = $this->laporan->filter($request);

        return view('laporan-ikm.index', [
            'r' => $this->laporan->build($filter),
            'perusahaanOpsi' => IkmMaster::perusahaan(),
            'desaOpsi' => IkmMaster::desaLaporan($filter['perusahaan']),
            'desaPerusahaan' => IkmMaster::forLaporan(),
            'semuaDesa' => IkmMaster::desaLaporan(),
            'tahunOpsi' => $this->laporan->tahunList(),
            'qs' => http_build_query(array_filter($request->only(['perusahaan', 'desa', 'tahun', 'dari', 'sampai']), fn ($v) => $v !== null && $v !== '')),
        ]);
    }

    public function excel(Request $request, LaporanIkmExcel $excel)
    {
        $filter = $this->laporan->filter($request);
        $path = $excel->build($this->laporan->build($filter), $this->laporan->query($filter));

        return response()->download($path, $this->namaFile($filter) . '.xlsx')->deleteFileAfterSend(true);
    }

    public function pdf(Request $request)
    {
        $filter = $this->laporan->filter($request);
        $html = view('laporan-ikm.pdf', ['r' => $this->laporan->build($filter)])->render();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('chroot', public_path());
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $this->namaFile($filter) . '.pdf"',
        ]);
    }

    /** Laporan Word dari template master (menu Template Laporan), diisi data sesuai filter. */
    public function word(Request $request, \App\Services\LaporanTemplate\TemplateLaporan $template)
    {
        $filter = $this->laporan->filter($request);
        $path = $template->isi($filter);

        return response()->download($path, $this->namaFile($filter) . '.docx')->deleteFileAfterSend(true);
    }

    private function namaFile(array $f): string
    {
        $bagian = ['Laporan IKM PPM', $f['perusahaan'] ?: 'Bayan Group'];
        if ($f['desa']) {
            $bagian[] = IkmMaster::namaDesa($f['desa']);
        }
        $bagian[] = match (true) {
            $f['dari'] || $f['sampai'] => trim(($f['dari'] ?? '') . '_' . ($f['sampai'] ?? ''), '_'),
            default => (string) $f['tahun'],
        };

        return preg_replace('/[\\\\\/:*?"<>|]/', '', implode(' - ', $bagian));
    }
}
