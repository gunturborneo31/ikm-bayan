<?php

namespace App\Services;

use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Impor master data kuesioner IKM v2 dari data/master_data_ikm_ppm.json.
 *
 * - ppm_perusahaan: kode BT/TA/TJ/FSP di-upsert dengan nama dari master. Nama lama
 *   yang berubah dicatat di storage/app/backup/. Kode lain (mis. BAYAN) dibiarkan.
 * - ppm_desa: dicocokkan lewat nama (ID lama tetap); desa baru ditambahkan.
 *   Desa yang tidak ada di master tidak dihapus (dipakai data lama).
 * - ppm_perusahaan_desa & ppm_ikm_rincian_lokasi: diganti sesuai master.
 * - ppm_ikm_rincian: di-upsert; rincian yang hilang dari master tidak dihapus
 *   agar kuesioner lama yang memilihnya tetap punya nama.
 *
 * Aman dijalankan berulang kali.
 */
class IkmMasterData
{
    public const FILE = 'data/master_data_ikm_ppm.json';

    public function importFile(?string $path = null): array
    {
        $path ??= base_path(self::FILE);
        if (! is_file($path)) {
            throw new RuntimeException("File master IKM tidak ditemukan: {$path}");
        }

        return $this->import(json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR));
    }

    public function import(array $data): array
    {
        foreach (['perusahaan', 'desa', 'rincian_per_lokasi', 'pilihan_program'] as $key) {
            if (! isset($data[$key]) || ! is_array($data[$key])) {
                throw new RuntimeException("Format master IKM tidak sesuai: bagian \"{$key}\" tidak ada.");
            }
        }

        $kategoriSah = IkmKuesioner::kategori();
        $now = now();
        $summary = ['perusahaan' => 0, 'desa' => 0, 'desa_baru' => 0, 'perusahaan_desa' => 0, 'rincian' => 0, 'pilihan' => 0, 'nama_perusahaan_berubah' => []];

        DB::transaction(function () use ($data, $kategoriSah, $now, &$summary) {
            // Perusahaan
            $kodes = [];
            $namaLama = DB::table('ppm_perusahaan')->pluck('nama', 'kode')->all();
            foreach (array_values($data['perusahaan']) as $i => $p) {
                $kode = strtoupper(trim($p['kode']));
                if (isset($namaLama[$kode]) && $namaLama[$kode] !== $p['nama']) {
                    $summary['nama_perusahaan_berubah'][$kode] = ['lama' => $namaLama[$kode], 'baru' => $p['nama']];
                }
                $values = ['nama' => $p['nama'], 'is_grup' => false, 'urutan' => $i + 1, 'updated_at' => $now];
                array_key_exists($kode, $namaLama)
                    ? DB::table('ppm_perusahaan')->where('kode', $kode)->update($values)
                    : DB::table('ppm_perusahaan')->insert($values + ['kode' => $kode, 'created_at' => $now]);
                $kodes[] = $kode;
            }
            $summary['perusahaan'] = count($kodes);
            if ($summary['nama_perusahaan_berubah']) {
                $this->backup('nama-perusahaan', $summary['nama_perusahaan_berubah']);
            }

            // Desa
            $desaIds = [];
            $urutanAkhir = (int) DB::table('ppm_desa')->max('urutan');
            foreach ($data['desa'] as $d) {
                $nama = trim(is_array($d) ? ($d['nama'] ?? '') : (string) $d);
                if ($nama === '') {
                    continue;
                }
                $id = DB::table('ppm_desa')->where('nama', $nama)->value('id');
                if ($id) {
                    DB::table('ppm_desa')->where('id', $id)->update(['is_active' => true, 'updated_at' => $now]);
                } else {
                    $id = DB::table('ppm_desa')->insertGetId(['nama' => $nama, 'urutan' => ++$urutanAkhir, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now]);
                    $summary['desa_baru']++;
                }
                $desaIds[$nama] = (int) $id;
            }
            $summary['desa'] = count($desaIds);
            $desaId = function (string $nama, string $konteks) use ($desaIds): int {
                if (! isset($desaIds[$nama])) {
                    throw new RuntimeException("Desa \"{$nama}\" ({$konteks}) tidak ada di daftar desa master.");
                }

                return $desaIds[$nama];
            };

            // Desa binaan per perusahaan (A2)
            DB::table('ppm_perusahaan_desa')->delete();
            foreach ($data['perusahaan'] as $p) {
                $kode = strtoupper(trim($p['kode']));
                foreach (array_values($p['desa'] ?? []) as $i => $nama) {
                    DB::table('ppm_perusahaan_desa')->insert([
                        'perusahaan_kode' => $kode,
                        'desa_id' => $desaId($nama, "perusahaan {$kode}"),
                        'urutan' => $i,
                    ]);
                    $summary['perusahaan_desa']++;
                }
            }

            // Rincian program
            $urutan = 0;
            $rincian = [];
            foreach ($data['rincian_per_lokasi'] as $r) {
                $id = $r['id_rincian'];
                if (! in_array($r['kategori'], $kategoriSah, true)) {
                    throw new RuntimeException("Kategori \"{$r['kategori']}\" pada {$id} tidak ada di daftar pertanyaan A8.");
                }
                if (isset($rincian[$id]) && $rincian[$id]['kategori'] !== $r['kategori']) {
                    throw new RuntimeException("Rincian {$id} tercatat di dua kategori berbeda.");
                }
                $rincian[$id] ??= [
                    'id' => $id,
                    'nama' => $r['rincian'],
                    'kategori' => $r['kategori'],
                    'pilar' => $r['pilar'] ?? null,
                    'program' => $r['program'] ?? null,
                ];
            }
            ksort($rincian, SORT_NATURAL);
            foreach ($rincian as $row) {
                $ada = DB::table('ppm_ikm_rincian')->where('id', $row['id'])->exists();
                $values = $row + ['urutan' => $urutan++, 'updated_at' => $now];
                $ada
                    ? DB::table('ppm_ikm_rincian')->where('id', $row['id'])->update($values)
                    : DB::table('ppm_ikm_rincian')->insert($values + ['created_at' => $now]);
            }
            $summary['rincian'] = count($rincian);

            // Pilihan A8: perusahaan -> desa -> kategori -> rincian
            DB::table('ppm_ikm_rincian_lokasi')->delete();
            $rows = [];
            foreach ($data['pilihan_program'] as $kode => $perDesa) {
                if (! in_array($kode, $kodes, true)) {
                    throw new RuntimeException("Perusahaan \"{$kode}\" di pilihan_program tidak ada di daftar perusahaan.");
                }
                foreach ($perDesa as $namaDesa => $perKategori) {
                    $did = $desaId($namaDesa, "pilihan_program {$kode}");
                    foreach ($perKategori as $kategori => $items) {
                        foreach ($items as $item) {
                            $rid = $item['id_rincian'];
                            if (! isset($rincian[$rid])) {
                                throw new RuntimeException("Rincian {$rid} di pilihan_program tidak ada di rincian_per_lokasi.");
                            }
                            if ($rincian[$rid]['kategori'] !== $kategori) {
                                throw new RuntimeException("Rincian {$rid} ada di kategori \"{$kategori}\", padahal kategorinya \"{$rincian[$rid]['kategori']}\".");
                            }
                            $rows["{$kode}|{$did}|{$rid}"] = ['rincian_id' => $rid, 'perusahaan_kode' => $kode, 'desa_id' => $did];
                        }
                    }
                }
            }
            foreach (array_chunk(array_values($rows), 200) as $chunk) {
                DB::table('ppm_ikm_rincian_lokasi')->insert($chunk);
            }
            $summary['pilihan'] = count($rows);
        });

        IkmMaster::flush();

        return $summary;
    }

    private function backup(string $nama, array $data): void
    {
        $dir = storage_path('app/backup');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        file_put_contents(
            $dir . "/{$nama}-sebelum-master-ikm-" . now()->format('Ymd-His') . '.json',
            json_encode(['dibuat' => now()->toDateTimeString(), 'data' => $data], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }
}
