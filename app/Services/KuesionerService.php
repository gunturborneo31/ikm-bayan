<?php

namespace App\Services;

use App\Models\Kuesioner;
use App\Support\IkmKuesioner;
use App\Support\IkmMaster;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validasi, simpan dan tampilkan kuesioner IKM v2. Dipakai survei publik (/skm)
 * dan input petugas (/admin/input-responden) supaya aturannya sama persis.
 *
 * Nama field input:
 *   perusahaan_kode, desa_id                                  A1, A2
 *   nama_responden, usia, jenis_kelamin, pekerjaan,
 *   penerima_manfaat (Ya/Tidak)                               A3-A7
 *   kategori[] (kategori dicentang), rincian[] (id_rincian)   A8
 *   b1..b9 (nilai 4..1), b1_alasan..b9_alasan                 B1-B9
 *   c1 (Tahu / Tidak Tahu), c1_isian                          C1
 *   tanggal (khusus input petugas)
 */
class KuesionerService
{
    /** @return array data yang sudah dinormalkan, siap untuk save() */
    public function validate(array $input, bool $denganTanggal = false): array
    {
        $perusahaan = IkmMaster::perusahaan();
        $unsur = IkmKuesioner::unsur();
        $c1 = IkmKuesioner::c1();

        $rules = [
            'perusahaan_kode' => ['required', 'string', Rule::in(array_keys($perusahaan))],
            'desa_id' => ['required', 'integer'],
            'nama_responden' => ['required', 'string', 'max:150'],
            'usia' => ['required', 'integer', 'min:' . IkmKuesioner::usiaMin(), 'max:' . IkmKuesioner::usiaMax()],
            'jenis_kelamin' => ['required', Rule::in(IkmKuesioner::jenisKelamin())],
            'pekerjaan' => ['required', 'string', 'max:100'],
            'penerima_manfaat' => ['required', Rule::in(IkmKuesioner::penerimaManfaat())],
            'kategori' => ['nullable', 'array'],
            'kategori.*' => ['string', Rule::in(IkmMaster::kategori())],
            'rincian' => ['nullable', 'array'],
            'rincian.*' => ['string', 'max:12'],
            'c1' => ['required', Rule::in(array_keys($c1['opsi']))],
            'c1_isian' => ['required', 'string', 'max:2000'],
        ];
        $attributes = [
            'perusahaan_kode' => 'A1 Perusahaan pemberi bantuan',
            'desa_id' => 'A2 Nama desa',
            'nama_responden' => 'A3 Nama responden',
            'usia' => 'A4 Usia',
            'jenis_kelamin' => 'A5 Jenis kelamin',
            'pekerjaan' => 'A6 Pekerjaan',
            'penerima_manfaat' => 'A7 Penerima manfaat',
            'kategori' => 'A8 Program yang diketahui',
            'kategori.*' => 'A8 Kategori program',
            'rincian.*' => 'A8 Rincian program',
            'c1' => 'C1',
            'c1_isian' => 'Isian lanjutan C1',
            'tanggal' => 'Tanggal survei',
        ];
        foreach ($unsur as $no => $u) {
            $rules["b{$no}"] = ['required', 'integer', Rule::in(array_column($u['opsi'], 'nilai'))];
            $rules["b{$no}_alasan"] = ['nullable', 'string', 'max:2000'];
            $attributes["b{$no}"] = "B{$no}";
            $attributes["b{$no}_alasan"] = "Alasan B{$no}";
        }
        if ($denganTanggal) {
            // "Hari ini" menurut zona waktu lokasi survei, bukan UTC server
            $rules['tanggal'] = ['required', 'date_format:Y-m-d', 'before_or_equal:' . self::hariIni()];
        }

        $messages = [
            'required' => ':attribute wajib diisi.',
            'in' => ':attribute tidak valid.',
            'integer' => ':attribute harus berupa angka.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
            'usia.min' => 'A4 Usia minimal :min tahun.',
            'usia.max' => 'A4 Usia maksimal :max tahun.',
            'nama_responden.max' => 'A3 Nama responden terlalu panjang.',
            'pekerjaan.max' => 'A6 Pekerjaan terlalu panjang.',
            'date_format' => ':attribute bukan tanggal yang valid.',
            'tanggal.before_or_equal' => 'Tanggal survei tidak boleh melebihi hari ini.',
        ];
        foreach ($unsur as $no => $u) {
            $messages["b{$no}.required"] = "B{$no} belum dijawab.";
        }
        $messages['c1.required'] = 'C1 belum dijawab.';

        $data = Validator::make($input, $rules, $messages, $attributes)->validate();

        $errors = [];
        $kode = $data['perusahaan_kode'];
        $desaId = (int) $data['desa_id'];

        // A2: desa harus desa binaan perusahaan terpilih
        if (! array_key_exists($desaId, IkmMaster::desaPerusahaan($kode))) {
            throw ValidationException::withMessages(['desa_id' => 'A2 Desa/tempat ini bukan desa binaan ' . $perusahaan[$kode]
                . ' atau sedang dinonaktifkan di Master PPM.']);
        }

        // A8: rincian harus milik perusahaan & desa; kategori harus punya rincian di desa itu
        $pilihan = IkmMaster::pilihanProgram($kode, $desaId);
        $kategoriRincian = [];
        foreach ($pilihan as $kategori => $items) {
            foreach ($items as $rid => $_) {
                $kategoriRincian[$rid] = $kategori;
            }
        }
        $kategoriDipilih = array_values(array_unique($data['kategori'] ?? []));
        foreach ($kategoriDipilih as $kategori) {
            if (! isset($pilihan[$kategori])) {
                $errors['kategori'] = "A8 Kategori \"{$kategori}\" tidak punya program di desa ini.";
            }
        }
        $program = [];
        foreach (array_unique($data['rincian'] ?? []) as $rid) {
            if (! isset($kategoriRincian[$rid])) {
                $errors['rincian'] = 'A8 Ada rincian program yang tidak berjalan di desa ini untuk perusahaan terpilih.';
                continue;
            }
            $program[$kategoriRincian[$rid]][] = $rid;
        }
        // Rincian yang dicentang otomatis ikut mencentang kategorinya
        $kategoriFinal = array_values(array_unique(array_merge($kategoriDipilih, array_keys($program))));
        usort($kategoriFinal, fn ($a, $b) => array_search($a, IkmMaster::kategori(), true) <=> array_search($b, IkmMaster::kategori(), true));

        // B1-B9: label dari nilai, alasan wajib untuk jawaban tertentu
        $jawaban = [];
        foreach ($unsur as $no => $u) {
            $nilai = (int) $data["b{$no}"];
            $label = IkmKuesioner::labelJawaban($no, $nilai);
            $alasan = trim((string) ($data["b{$no}_alasan"] ?? ''));
            $perlu = IkmKuesioner::butuhAlasan($no, $label);
            if ($perlu && $alasan === '') {
                $errors["b{$no}_alasan"] = "Alasan B{$no} wajib diisi untuk jawaban \"{$label}\".";
            }
            $jawaban[$no] = ['jawaban' => $label, 'nilai' => $nilai, 'alasan' => $perlu ? $alasan : null];
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        $rows = [];
        foreach ($kategoriFinal as $kategori) {
            if (empty($program[$kategori])) {
                $rows[] = ['kategori' => $kategori, 'rincian_id' => null];
            }
            foreach ($program[$kategori] ?? [] as $rid) {
                $rows[] = ['kategori' => $kategori, 'rincian_id' => $rid];
            }
        }

        return [
            'perusahaan_kode' => $kode,
            'desa_id' => $desaId,
            'nama_responden' => trim($data['nama_responden']),
            'usia' => (int) $data['usia'],
            'jenis_kelamin' => $data['jenis_kelamin'],
            'pekerjaan' => trim($data['pekerjaan']),
            'penerima_manfaat' => $data['penerima_manfaat'] === 'Ya',
            'program' => $rows,
            'jawaban' => $jawaban,
            'c1_jawaban' => $data['c1'],
            'c1_isian' => trim($data['c1_isian']),
            'tanggal' => $data['tanggal'] ?? null,
        ];
    }

    /**
     * Simpan kuesioner baru atau ubah yang sudah ada.
     *
     * @param  array  $meta  client_uuid, input_oleh, sumber_input (hanya dipakai saat membuat baru)
     */
    public function save(array $data, ?Kuesioner $kuesioner = null, array $meta = []): Kuesioner
    {
        return DB::transaction(function () use ($data, $kuesioner, $meta) {
            $kuesioner ??= new Kuesioner();
            $tanggal = $data['tanggal'] ? Carbon::parse($data['tanggal']) : ($kuesioner->tanggal ?? Carbon::parse(self::hariIni()));

            $kuesioner->fill([
                'tanggal' => $tanggal->format('Y-m-d'),
                'tahun' => (int) $tanggal->format('Y'),
                'perusahaan_kode' => $data['perusahaan_kode'],
                'desa_id' => $data['desa_id'],
                'nama_responden' => $data['nama_responden'],
                'usia' => $data['usia'],
                'jenis_kelamin' => $data['jenis_kelamin'],
                'pekerjaan' => $data['pekerjaan'],
                'penerima_manfaat' => $data['penerima_manfaat'],
                'c1_jawaban' => $data['c1_jawaban'],
                'c1_isian' => $data['c1_isian'],
            ]);
            if (! $kuesioner->exists) {
                $kuesioner->client_uuid = $meta['client_uuid'] ?? null;
                $kuesioner->input_oleh = $meta['input_oleh'] ?? null;
                $kuesioner->sumber_input = $meta['sumber_input'] ?? null;
            }
            $kuesioner->save();

            $kuesioner->program()->delete();
            $kuesioner->program()->createMany($data['program']);

            $kuesioner->jawaban()->delete();
            foreach ($data['jawaban'] as $no => $j) {
                $kuesioner->jawaban()->create(['unsur' => $no] + $j);
            }

            return $kuesioner->load(['jawaban', 'program']);
        });
    }

    /** Tanggal hari ini (Y-m-d) di zona waktu lokasi survei (config skm.zona_waktu). */
    public static function hariIni(): string
    {
        return now(config('skm.zona_waktu', 'Asia/Makassar'))->toDateString();
    }

    /** Bentuk data untuk API/daftar: nama field sama dengan input form, ditambah label tampilan. */
    public function present(Kuesioner $k): array
    {
        $k->loadMissing(['jawaban', 'program']);
        $rincian = IkmMaster::rincian();

        $out = [
            'id' => $k->id,
            'client_uuid' => $k->client_uuid,
            'tanggal' => $k->tanggal?->format('Y-m-d'),
            'perusahaan_kode' => $k->perusahaan_kode,
            'perusahaan_nama' => IkmMaster::namaPerusahaan($k->perusahaan_kode),
            'desa_id' => $k->desa_id,
            'desa_nama' => IkmMaster::namaDesa($k->desa_id),
            'nama_responden' => $k->nama_responden,
            'usia' => $k->usia,
            'jenis_kelamin' => $k->jenis_kelamin,
            'pekerjaan' => $k->pekerjaan,
            'penerima_manfaat' => $k->penerima_manfaat ? 'Ya' : 'Tidak',
            'kategori' => $k->program->pluck('kategori')->unique()->values()->all(),
            'rincian' => $k->program->pluck('rincian_id')->filter()->values()->all(),
            'program' => $k->program->map(fn ($p) => [
                'kategori' => $p->kategori,
                'kategori_nama' => IkmMaster::namaKategori($p->kategori),
                'rincian_id' => $p->rincian_id,
                'rincian' => $p->rincian_id ? ($rincian[$p->rincian_id]['nama'] ?? $p->rincian_id) : null,
            ])->all(),
            'c1' => $k->c1_jawaban,
            'c1_isian' => $k->c1_isian,
            'sumber_input' => $k->sumber_input,
            'input_oleh' => $k->input_oleh,
            'penginput' => \App\Support\Akses::penginputLabel($k->input_oleh, $k->sumber_input),
            'updated_at' => $k->updated_at?->toIso8601String(),
        ];
        $total = 0;
        foreach ($k->jawaban as $j) {
            $out["b{$j->unsur}"] = $j->nilai;
            $out["b{$j->unsur}_jawaban"] = $j->jawaban;
            $out["b{$j->unsur}_alasan"] = $j->alasan;
            $total += $j->nilai;
        }
        $n = $k->jawaban->count();
        $out['ikm'] = $n ? round($total / $n * 25, 2) : null;

        return $out;
    }
}
