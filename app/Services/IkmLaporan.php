<?php

namespace App\Services;

use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Laporan IKM PPM (kuesioner v2). Isi dan urutannya sama dengan form:
 *
 *   1. Filter: perusahaan, desa, periode
 *   2. Profil responden (A3-A7)
 *   3. Program yang diketahui (A8)
 *   4. Nilai IKM: NRR per unsur B1-B9, IKM = rata-rata NRR x 25, mutu, alasan jawaban negatif
 *   5. Pertanyaan tambahan (C1)
 *   + Rekap per desa per perusahaan, per perusahaan, per desa, Bayan Group
 *
 * Dipakai halaman web, ekspor Excel dan ekspor PDF supaya angkanya selalu sama.
 */
class IkmLaporan
{
    /** Baca & rapikan filter dari request (?perusahaan=TA&desa=4&tahun=2026 atau &dari=..&sampai=..). */
    public function filter(Request $request): array
    {
        $perusahaan = strtoupper(trim((string) $request->query('perusahaan')));
        $perusahaan = array_key_exists($perusahaan, IkmMaster::perusahaan()) ? $perusahaan : null;

        $desaOpsi = $perusahaan ? IkmMaster::desaPerusahaan($perusahaan) : IkmMaster::desa();
        $desa = (int) $request->query('desa');
        $desa = array_key_exists($desa, $desaOpsi) ? $desa : null;

        $tanggal = function ($v): ?string {
            $v = trim((string) $v);
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                return null;
            }
            [$y, $m, $d] = array_map('intval', explode('-', $v));

            return checkdate($m, $d, $y) ? $v : null;
        };
        $dari = $tanggal($request->query('dari'));
        $sampai = $tanggal($request->query('sampai'));
        if ($dari && $sampai && $dari > $sampai) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $tahunList = $this->tahunList();
        $tahun = $request->query('tahun');
        if ($dari || $sampai) {
            $tahun = null; // rentang tanggal mengalahkan pilihan tahun
        } elseif ($tahun === 'semua') {
            $tahun = 'semua';
        } elseif (in_array((int) $tahun, $tahunList, true)) {
            $tahun = (int) $tahun;
        } else {
            $tahun = $this->tahunDefault();
        }

        return [
            'perusahaan' => $perusahaan,
            'desa' => $desa,
            'tahun' => $tahun,
            'dari' => $dari,
            'sampai' => $sampai,
        ];
    }

    /**
     * Filter halaman publik (beranda & Info Responden): ?Tahun=YYYY&perusahaan=KODE.
     * Tahun default = tahun berjalan bila sudah ada data, selain itu tahun terbaru.
     *
     * @return array{tahun_list: int[], tahun: int, perusahaan: ?string, perusahaan_opsi: array<string, string>, filter: callable}
     */
    public function publikFilter(Request $request): array
    {
        $tahunList = $this->tahunList();
        $diminta = (int) $request->query('Tahun');
        $tahun = in_array($diminta, $tahunList, true) ? $diminta : $this->tahunDefault();

        $perusahaan = IkmMaster::perusahaan();
        $kode = strtoupper(trim((string) $request->query('perusahaan')));
        $kode = array_key_exists($kode, $perusahaan) ? $kode : null;

        return [
            'tahun_list' => $tahunList,
            'tahun' => $tahun,
            'perusahaan' => $kode,
            'perusahaan_opsi' => collect($perusahaan)->map(fn ($nama, $k) => "{$k} · {$nama}")->all(),
            'filter' => fn ($t) => ['perusahaan' => $kode, 'desa' => null, 'tahun' => $t, 'dari' => null, 'sampai' => null],
        ];
    }

    /** Tahun yang punya data, terbaru dulu; tahun berjalan selalu ada. */
    public function tahunList(): array
    {
        return DB::table('ppm_kuesioner')->distinct()->pluck('tahun')->map(fn ($y) => (int) $y)
            ->push((int) now()->year)->unique()->sortDesc()->values()->all();
    }

    /**
     * Tahun bawaan filter: tahun berjalan bila sudah ada kuesioner, selain itu
     * tahun terakhir yang punya data (mis. awal Januari sebelum ada survei baru).
     */
    public function tahunDefault(): int
    {
        $sekarang = (int) now()->year;
        if (DB::table('ppm_kuesioner')->where('tahun', $sekarang)->exists()) {
            return $sekarang;
        }

        return (int) (DB::table('ppm_kuesioner')->where('tahun', '<', $sekarang)->max('tahun') ?? $sekarang);
    }

    public function periodeLabel(array $f): string
    {
        $fmt = fn ($d) => Carbon::parse($d)->locale('id')->translatedFormat('j F Y');

        return match (true) {
            $f['dari'] && $f['sampai'] => $fmt($f['dari']) . ' s/d ' . $fmt($f['sampai']),
            (bool) $f['dari'] => 'Sejak ' . $fmt($f['dari']),
            (bool) $f['sampai'] => 'Sampai ' . $fmt($f['sampai']),
            $f['tahun'] === 'semua' => 'Semua periode',
            default => 'Tahun ' . $f['tahun'],
        };
    }

    /** Query kuesioner sesuai filter. */
    public function query(array $f): Builder
    {
        return DB::table('ppm_kuesioner as k')
            ->when($f['perusahaan'], fn ($q, $v) => $q->where('k.perusahaan_kode', $v))
            ->when($f['desa'], fn ($q, $v) => $q->where('k.desa_id', $v))
            ->when(is_int($f['tahun']), fn ($q) => $q->where('k.tahun', $f['tahun']))
            ->when($f['dari'], fn ($q, $v) => $q->where('k.tanggal', '>=', $v))
            ->when($f['sampai'], fn ($q, $v) => $q->where('k.tanggal', '<=', $v));
    }

    public function build(array $f): array
    {
        $jumlah = (int) $this->query($f)->count();

        return [
            'filter' => $f + [
                'perusahaan_nama' => $f['perusahaan'] ? IkmMaster::namaPerusahaan($f['perusahaan']) : 'Semua perusahaan (Bayan Group)',
                'desa_nama' => $f['desa'] ? IkmMaster::namaDesa($f['desa']) : 'Semua desa / tempat',
                'periode' => $this->periodeLabel($f),
            ],
            'jumlah' => $jumlah,
            'profil' => $this->profil($f, $jumlah),
            'program' => $this->program($f, $jumlah),
            'ikm' => $this->ikm($f),
            'c1' => $this->c1($f, $jumlah),
            'rekap' => $this->rekap($f),
            'mutu_tabel' => IkmKuesioner::tabelMutu(),
            'dibuat' => now(config('skm.zona_waktu', 'Asia/Makassar'))->locale('id')->translatedFormat('j F Y H:i T'),
        ];
    }

    // ── 2. Profil responden (A3-A7) ─────────────────────────────────────

    private function profil(array $f, int $jumlah): array
    {
        $jk = $this->query($f)->selectRaw('k.jenis_kelamin as label, COUNT(*) as n')->groupBy('k.jenis_kelamin')->pluck('n', 'label')->all();
        $jenisKelamin = [];
        foreach (IkmKuesioner::jenisKelamin() as $label) {
            $jenisKelamin[$label] = (int) ($jk[$label] ?? 0);
        }

        $usia = array_fill_keys(array_keys(IkmKuesioner::KELOMPOK_USIA), 0);
        foreach ($this->query($f)->selectRaw('k.usia, COUNT(*) as n')->groupBy('k.usia')->get() as $row) {
            $kelompok = IkmKuesioner::kelompokUsia((int) $row->usia);
            if ($kelompok) {
                $usia[$kelompok] += (int) $row->n;
            }
        }
        $usiaStat = $this->query($f)->selectRaw('AVG(k.usia) as rata, MIN(k.usia) as min, MAX(k.usia) as max')->first();

        // Pekerjaan diisi bebas: digabung tanpa membedakan huruf besar/kecil & spasi
        $pekerjaan = [];
        foreach ($this->query($f)->selectRaw('k.pekerjaan, COUNT(*) as n')->groupBy('k.pekerjaan')->get() as $row) {
            $key = mb_strtolower(preg_replace('/\s+/', ' ', trim($row->pekerjaan)));
            $pekerjaan[$key] ??= ['label' => mb_convert_case($key, MB_CASE_TITLE), 'n' => 0];
            $pekerjaan[$key]['n'] += (int) $row->n;
        }
        uasort($pekerjaan, fn ($a, $b) => [$b['n'], $a['label']] <=> [$a['n'], $b['label']]);

        $pm = $this->query($f)->selectRaw('k.penerima_manfaat as v, COUNT(*) as n')->groupBy('k.penerima_manfaat')->pluck('n', 'v')->all();

        return [
            'jumlah' => $jumlah,
            'jenis_kelamin' => $jenisKelamin,
            'kelompok_usia' => $usia,
            'usia' => [
                'rata' => $usiaStat?->rata !== null ? round((float) $usiaStat->rata, 1) : null,
                'min' => $usiaStat?->min,
                'max' => $usiaStat?->max,
            ],
            'pekerjaan' => array_column(array_values($pekerjaan), 'n', 'label'),
            'penerima_manfaat' => ['Ya' => (int) ($pm[1] ?? 0), 'Tidak' => (int) ($pm[0] ?? 0)],
        ];
    }

    // ── 3. Program yang diketahui (A8) ──────────────────────────────────

    private function program(array $f, int $jumlah): array
    {
        $ids = $this->query($f)->select('k.id');

        $perKategori = DB::table('ppm_kuesioner_program')->whereIn('kuesioner_id', $ids)
            ->selectRaw('kategori, COUNT(DISTINCT kuesioner_id) as n')->groupBy('kategori')->pluck('n', 'kategori')->all();
        // Program Master PPM, ditambah kategori lama yang masih ada di jawaban terdahulu
        $urutan = array_values(array_unique(array_merge(IkmMaster::kategori(), array_keys($perKategori))));
        $kategori = [];
        foreach ($urutan as $k) {
            $kategori[IkmMaster::namaKategori($k)] = (int) ($perKategori[$k] ?? 0);
        }

        $rincianMaster = IkmMaster::rincian();
        $kategoriUrut = array_flip($urutan);
        $rincian = DB::table('ppm_kuesioner_program')->whereIn('kuesioner_id', $ids)->whereNotNull('rincian_id')
            ->selectRaw('rincian_id, kategori, COUNT(DISTINCT kuesioner_id) as n')->groupBy('rincian_id', 'kategori')->get()
            ->map(fn ($r) => [
                'id' => $r->rincian_id,
                'nama' => $rincianMaster[$r->rincian_id]['nama'] ?? $r->rincian_id,
                'kategori_id' => $r->kategori,
                'kategori' => IkmMaster::namaKategori($r->kategori),
                'n' => (int) $r->n,
            ])
            ->sort(fn ($a, $b) => [$kategoriUrut[$a['kategori_id']] ?? 999, -$a['n'], $a['id']] <=> [$kategoriUrut[$b['kategori_id']] ?? 999, -$b['n'], $b['id']])
            ->values()->all();

        $tahuSatu = (int) DB::table('ppm_kuesioner_program')->whereIn('kuesioner_id', $ids)->distinct()->count('kuesioner_id');

        // Untuk tampilan: hanya kategori yang dipilih, terbanyak dulu (urutan master bila sama)
        $posisi = array_flip(array_keys($kategori));
        $dipilih = array_filter($kategori);
        uksort($dipilih, fn ($a, $b) => [$dipilih[$b], $posisi[$a]] <=> [$dipilih[$a], $posisi[$b]]);

        return [
            'kategori' => $kategori,
            'kategori_dipilih' => $dipilih,
            'kategori_catatan' => count($dipilih) . ' dari ' . count($kategori) . ' kategori dipilih responden; kategori lain (0) tidak ditampilkan.',
            'rincian' => $rincian,
            'responden_memilih' => $tahuSatu,
            'responden_tidak_memilih' => max(0, $jumlah - $tahuSatu),
        ];
    }

    // ── 4. Nilai IKM (B1-B9) ────────────────────────────────────────────

    public function ikm(array $f): array
    {
        $ids = $this->query($f)->select('k.id');
        $unsur = IkmKuesioner::unsur();

        $dist = [];
        foreach (DB::table('ppm_kuesioner_jawaban')->whereIn('kuesioner_id', $ids)
            ->selectRaw('unsur, nilai, COUNT(*) as n')->groupBy('unsur', 'nilai')->get() as $row) {
            $dist[(int) $row->unsur][(int) $row->nilai] = (int) $row->n;
        }

        $alasan = DB::table('ppm_kuesioner_jawaban as j')
            ->join('ppm_kuesioner as k', 'k.id', '=', 'j.kuesioner_id')
            ->whereIn('j.kuesioner_id', $ids)->whereNotNull('j.alasan')->where('j.alasan', '!=', '')
            ->orderBy('j.unsur')->orderBy('j.nilai')->orderBy('k.tanggal')->orderBy('k.id')
            ->get(['j.unsur', 'j.jawaban', 'j.nilai', 'j.alasan', 'k.id', 'k.nama_responden', 'k.desa_id', 'k.perusahaan_kode', 'k.tanggal'])
            ->groupBy('unsur');

        $rows = [];
        $nrrList = [];
        foreach ($unsur as $no => $u) {
            $distribusi = [];
            $n = $total = 0;
            foreach ($u['opsi'] as $o) {
                $c = $dist[$no][$o['nilai']] ?? 0;
                $distribusi[] = ['label' => $o['label'], 'nilai' => $o['nilai'], 'n' => $c];
                $n += $c;
                $total += $c * $o['nilai'];
            }
            $nrr = $n ? $total / $n : null;
            if ($nrr !== null) {
                $nrrList[] = $nrr;
            }
            $rows[$no] = [
                'no' => $no,
                'kode' => $u['kode'],
                'nama' => $u['nama'],
                'teks' => $u['teks'],
                'n' => $n,
                'distribusi' => $distribusi,
                'nrr' => $nrr !== null ? round($nrr, 3) : null,
                'nilai' => $nrr !== null ? round($nrr * 25, 2) : null,
                'mutu' => IkmKuesioner::mutu($nrr !== null ? $nrr * 25 : null),
                'alasan' => ($alasan[$no] ?? collect())->map(fn ($a) => [
                    'jawaban' => $a->jawaban,
                    'nilai' => (int) $a->nilai,
                    'alasan' => $a->alasan,
                    'nama' => $a->nama_responden,
                    'desa' => IkmMaster::namaDesa((int) $a->desa_id),
                    'perusahaan' => $a->perusahaan_kode,
                    'tanggal' => $a->tanggal,
                ])->values()->all(),
            ];
        }

        $rataNrr = count($nrrList) === count($unsur) && $nrrList ? array_sum($nrrList) / count($nrrList) : null;
        $ikm = $rataNrr !== null ? round($rataNrr * 25, 2) : null;

        return [
            'unsur' => $rows,
            'rata_nrr' => $rataNrr !== null ? round($rataNrr, 3) : null,
            'nilai' => $ikm,
            'mutu' => IkmKuesioner::mutu($ikm),
        ];
    }

    // ── 5. Pertanyaan tambahan (C1) ─────────────────────────────────────

    private function c1(array $f, int $jumlah): array
    {
        $c1 = IkmKuesioner::c1();
        $counts = $this->query($f)->selectRaw('k.c1_jawaban as v, COUNT(*) as n')->groupBy('k.c1_jawaban')->pluck('n', 'v')->all();
        $isian = $this->query($f)->whereNotNull('k.c1_isian')->where('k.c1_isian', '!=', '')
            ->orderBy('k.tanggal')->orderBy('k.id')
            ->get(['k.c1_jawaban', 'k.c1_isian', 'k.nama_responden', 'k.desa_id', 'k.perusahaan_kode'])
            ->groupBy('c1_jawaban');

        $opsi = [];
        foreach ($c1['opsi'] as $nilai => $lanjutan) {
            $n = (int) ($counts[$nilai] ?? 0);
            $opsi[$nilai] = [
                'n' => $n,
                'persen' => $jumlah ? round($n / $jumlah * 100, 1) : null,
                'pertanyaan' => $lanjutan['label'],
                'jawaban' => ($isian[$nilai] ?? collect())->map(fn ($r) => [
                    'isian' => $r->c1_isian,
                    'nama' => $r->nama_responden,
                    'desa' => IkmMaster::namaDesa((int) $r->desa_id),
                    'perusahaan' => $r->perusahaan_kode,
                ])->values()->all(),
            ];
        }

        return ['teks' => $c1['teks'], 'opsi' => $opsi];
    }

    // ── Rekap per tingkat ──────────────────────────────────────────────

    /**
     * Empat tingkat rekap: per desa per perusahaan, per perusahaan, per desa, Bayan Group.
     * Baris mengikuti master (pasangan tanpa data tetap tampil dengan n = 0).
     */
    private function rekap(array $f): array
    {
        $ids = $this->query($f)->select('k.id');
        $agg = fn (array $cols) => DB::table('ppm_kuesioner_jawaban as j')
            ->join('ppm_kuesioner as k', 'k.id', '=', 'j.kuesioner_id')
            ->whereIn('j.kuesioner_id', $ids)
            ->selectRaw(implode(', ', array_merge($cols, ['j.unsur', 'AVG(j.nilai) as nrr', 'COUNT(DISTINCT k.id) as n'])))
            ->groupBy(array_merge(array_map(fn ($c) => explode(' as ', $c)[0], $cols), ['j.unsur']))
            ->get();

        $susun = function ($rows, callable $key) {
            $out = [];
            foreach ($rows as $r) {
                $k = $key($r);
                $out[$k]['nrr'][(int) $r->unsur] = (float) $r->nrr;
                $out[$k]['n'] = max($out[$k]['n'] ?? 0, (int) $r->n);
            }

            return $out;
        };
        $baris = function (array $label, ?array $data) {
            $nrr = $data['nrr'] ?? [];
            $ikm = count($nrr) === 9 ? round(array_sum($nrr) / 9 * 25, 2) : null;

            return $label + [
                'n' => $data['n'] ?? 0,
                'nrr' => array_map(fn ($v) => round($v, 3), $nrr),
                'ikm' => $ikm,
                'mutu' => IkmKuesioner::mutu($ikm),
            ];
        };

        $perusahaan = $f['perusahaan'] ? [$f['perusahaan'] => IkmMaster::namaPerusahaan($f['perusahaan'])] : IkmMaster::perusahaan();
        $desaFilter = fn ($id) => ! $f['desa'] || $f['desa'] === $id;

        $pd = $susun($agg(['k.perusahaan_kode as p', 'k.desa_id as d']), fn ($r) => $r->p . '|' . $r->d);
        $perDesaPerusahaan = [];
        foreach ($perusahaan as $kode => $nama) {
            foreach (IkmMaster::desaPerusahaan($kode) as $id => $desa) {
                if ($desaFilter($id)) {
                    $perDesaPerusahaan[] = $baris(['perusahaan_kode' => $kode, 'perusahaan' => $nama, 'desa_id' => $id, 'desa' => $desa], $pd["{$kode}|{$id}"] ?? null);
                }
            }
        }

        $pp = $susun($agg(['k.perusahaan_kode as p']), fn ($r) => $r->p);
        $perPerusahaan = [];
        foreach ($perusahaan as $kode => $nama) {
            $perPerusahaan[] = $baris(['perusahaan_kode' => $kode, 'perusahaan' => $nama], $pp[$kode] ?? null);
        }

        $dd = $susun($agg(['k.desa_id as d']), fn ($r) => (int) $r->d);
        $perDesa = [];
        $desaList = $f['perusahaan'] ? IkmMaster::desaPerusahaan($f['perusahaan']) : IkmMaster::desa();
        foreach ($desaList as $id => $nama) {
            if ($desaFilter($id)) {
                $perDesa[] = $baris(['desa_id' => $id, 'desa' => $nama, 'perusahaan' => implode(', ', IkmMaster::perusahaanDesa()[$id] ?? [])], $dd[$id] ?? null);
            }
        }

        $gg = $susun($agg([]), fn () => 'grup');
        $grup = $baris(['nama' => 'Bayan Group'], $gg['grup'] ?? null);

        return [
            'per_desa_perusahaan' => $perDesaPerusahaan,
            'per_perusahaan' => $perPerusahaan,
            'per_desa' => $perDesa,
            'grup' => $grup,
        ];
    }
}
