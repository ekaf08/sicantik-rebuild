<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Bo\Pokja3Controller;
use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Support\Pokja1;
use App\Http\Controllers\Bo\Pokja4Controller;
use App\Http\Controllers\Bo\Pokja2Controller;

class DataUmumController extends Controller
{
    public function kelurahan($idKec, $activeTab = 'data_umum')
    {
        $kec = DB::table('m_kecamatan')->where('id_kec', $idKec)->first();
        abort_if(!$kec, 404);

        $kolom = $this->kolom('data_umum_2026');

        $baris = DB::table('m_kelurahan')
            ->where('kode_kec_bpjs', $kec->kode_bpjs)
            ->orderBy('nama_kel')->get();

        $data = DB::table('data_umum_2026')
            ->where('id_kec', $idKec)
            ->where('periode', 2026)
            ->whereNotNull('id_kel')
            ->get()
            ->keyBy('id_kel');

        // Tiap kelurahan = 1
        foreach ($baris as $kel) {
            if ($data->has($kel->id_kel)) {
                $data[$kel->id_kel]->kelurahan = 1;
            } else {
                $data[$kel->id_kel] = (object) ['id_kel' => $kel->id_kel, 'kelurahan' => 1];
            }
        }

        // Dasa Wisma
        $jmlDasaWisma = DB::table('d_dasa_wisma_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->selectRaw('id_kel, COUNT(*) AS total')
            ->groupBy('id_kel')->pluck('total', 'id_kel');

        foreach ($baris as $kel) {
            $jml = $jmlDasaWisma[$kel->id_kel] ?? 0;
            if ($data->has($kel->id_kel)) {
                $data[$kel->id_kel]->dasa_wisma = $jml;
            } else {
                $data[$kel->id_kel] = (object) ['id_kel' => $kel->id_kel, 'dasa_wisma' => $jml];
            }
        }

        // Kader (khusus kelurahan)
        $kader = DB::table('d_kader_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->whereNotNull('id_kel')
            ->selectRaw('id_kel, jenis_kader, jenis_kelamin, COUNT(*) AS total')
            ->groupBy('id_kel', 'jenis_kader', 'jenis_kelamin')
            ->get();

        foreach ($kader as $r) {
            $alias = $r->jenis_kader . '_' . strtolower($r->jenis_kelamin);
            if (!$data->has($r->id_kel)) {
                $data[$r->id_kel] = (object) ['id_kel' => $r->id_kel];
            }
            $data[$r->id_kel]->$alias = $r->total;
        }

        // Penduduk
        $pend = DB::table('d_penduduk_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->selectRaw("id_kel,
                COUNT(*) FILTER (WHERE kepala_keluarga) AS kk,
                COUNT(*) FILTER (WHERE jenis_kelamin = 'L') AS jumlah_jiwa_l,
                COUNT(*) FILTER (WHERE jenis_kelamin = 'P') AS jumlah_jiwa_p")
            ->groupBy('id_kel')->get();

        foreach ($pend as $r) {
            if (!$data->has($r->id_kel)) {
                $data[$r->id_kel] = (object) ['id_kel' => $r->id_kel];
            }
            $data[$r->id_kel]->kk = $r->kk;
            $data[$r->id_kel]->jumlah_jiwa_l = $r->jumlah_jiwa_l;
            $data[$r->id_kel]->jumlah_jiwa_p = $r->jumlah_jiwa_p;
        }

        // RW
        $rw = DB::table('d_lembaga_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)
            ->where('jenis', 'rw')->whereNull('deleted_at')
            ->selectRaw('id_kel, COUNT(*) AS total')
            ->groupBy('id_kel')->pluck('total', 'id_kel');

        foreach ($rw as $idKel => $total) {
            if (!$data->has($idKel)) {
                $data[$idKel] = (object) ['id_kel' => $idKel];
            }
            $data[$idKel]->rw = $total;
        }

        // === BARIS TAMBAHAN: TP PKK KECAMATAN Data Umum ===
        $tpDataUmum = DB::table('data_umum_2026')
            ->where('id_kec', $idKec)
            ->whereNull('id_kel')
            ->where('periode', 2026)
            ->first() ?? (object) ['id_kec' => $idKec, 'id_kel' => null];

        $kaderTpKec = DB::table('d_kader_2026')
            ->where('id_kec', $idKec)
            ->whereNull('id_kel')
            ->where('periode', 2026)
            ->whereNull('deleted_at')
            ->whereIn('jenis_kader', ['anggota_tp_pkk', 'umum'])
            ->selectRaw('jenis_kader, jenis_kelamin, COUNT(*) AS total')
            ->groupBy('jenis_kader', 'jenis_kelamin')
            ->get();

        foreach ($kaderTpKec as $r) {
            $alias = $r->jenis_kader . '_' . strtolower($r->jenis_kelamin);
            $tpDataUmum->$alias = $r->total;
        }

        $data['tp_pkk'] = $tpDataUmum;

        // ===== Pokja 2 =====
        $dataPokja2 = collect();

        $mapPokja2 = [
            'warga_3_buta' => 'warga_buta',   'tpk3_pkk' => 'tpk3_pkk',
            'damas_pkk' => 'damas_pkk',       'pemula_psrt' => 'up2k_pemula',
            'madya_psrt' => 'up2k_madya',     'anggota' => 'koperasi_anggota',
            'tutor_kf' => 'tutor_kf',         'kader_koperasi' => 'kader_koperasi',
            'kader_keterampilan' => 'kader_keterampilan',
            'kader_bkb' => 'kader_bkb',       'lp3_pkk' => 'lp3_pkk',
        ];

        $cacah = DB::table('d_kader_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->whereIn('jenis_kader', array_values($mapPokja2))
            ->selectRaw('id_kel, jenis_kader, COUNT(*) AS total')
            ->groupBy('id_kel', 'jenis_kader')->get();

        $aliasDariJenis = array_flip($mapPokja2);
        foreach ($cacah as $r) {
            if (!$dataPokja2->has($r->id_kel)) {
                $dataPokja2[$r->id_kel] = (object) ['id_kel' => $r->id_kel];
            }
            $dataPokja2[$r->id_kel]->{$aliasDariJenis[$r->jenis_kader]} = $r->total;
        }

        $bkb = DB::table('d_bkb_kelompok_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->selectRaw('id_kel, COUNT(*) AS kelp, COALESCE(SUM(jumlah_ape),0) AS ape,
                        COUNT(*) FILTER (WHERE is_simulasi) AS simulasi')
            ->groupBy('id_kel')->get();

        foreach ($bkb as $r) {
            if (!$dataPokja2->has($r->id_kel)) {
                $dataPokja2[$r->id_kel] = (object) ['id_kel' => $r->id_kel];
            }
            $dataPokja2[$r->id_kel]->bkb_kelp = $r->kelp;
            $dataPokja2[$r->id_kel]->bkb_ape = $r->ape;
            $dataPokja2[$r->id_kel]->bkb_kelp_simulasi = $r->simulasi;
        }

        $ibu = DB::table('d_bkb_ibu_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->selectRaw('id_kel, COUNT(*) AS total')
            ->groupBy('id_kel')->pluck('total', 'id_kel');

        foreach ($ibu as $idKel => $total) {
            if (!$dataPokja2->has($idKel)) {
                $dataPokja2[$idKel] = (object) ['id_kel' => $idKel];
            }
            $dataPokja2[$idKel]->bkb_ibu_peserta = $total;
        }

        $tabelBelajar = [
            'paket_a_klp'   => 'm_detail_kelompok_belajar_a',
            'paket_b_klp'   => 'm_detail_kelompok_belajar_b',
            'paket_c_klp'   => 'm_detail_kelompok_belajar_c',
            'paket_a_warga' => 'm_detail_warga_belajar_a',
            'paket_b_warga' => 'm_detail_warga_belajar_b',
            'paket_c_warga' => 'm_detail_warga_belajar_c',
        ];

        foreach ($tabelBelajar as $alias => $namaTabel) {
            $rows = DB::table($namaTabel)
                ->where('id_kec', $idKec)
                ->whereNotNull('id_kel')
                ->selectRaw('id_kel, COUNT(*) AS total')
                ->groupBy('id_kel')
                ->pluck('total', 'id_kel');

            foreach ($rows as $idKel => $total) {
                if (!$dataPokja2->has($idKel)) {
                    $dataPokja2[$idKel] = (object) ['id_kel' => $idKel];
                }
                $dataPokja2[$idKel]->$alias = $total;
            }
        }

        // Pokja 2: KF (Kelompok Belajar & Warga Belajar)
        $tabelKf = [
            'kf_klp'   => 'm_kelompok_belajar_pokja2_kf',
            'kf_warga' => 'm_warga_belajar_pokja2_kf',
        ];

        foreach ($tabelKf as $alias => $namaTabel) {
            $rows = DB::table($namaTabel)
                ->where('id_kec', $idKec)
                ->where('periode', 2026)
                ->whereNull('deleted_at')
                ->whereNotNull('id_kel')
                ->selectRaw('id_kel, COUNT(*) AS total')
                ->groupBy('id_kel')
                ->pluck('total', 'id_kel');

            foreach ($rows as $idKel => $total) {
                if (!$dataPokja2->has($idKel)) {
                    $dataPokja2[$idKel] = (object) ['id_kel' => $idKel];
                }
                $dataPokja2[$idKel]->$alias = $total;
            }
        }

        $pd = DB::table('d_paud_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->selectRaw('id_kel, COUNT(DISTINCT npsn) AS lembaga,
                         COUNT(*) FILTER (WHERE nama_pegawai IS NOT NULL) AS tutor')
            ->groupBy('id_kel')->get();

        foreach ($pd as $r) {
            if (!$dataPokja2->has($r->id_kel)) {
                $dataPokja2[$r->id_kel] = (object) ['id_kel' => $r->id_kel];
            }
            $dataPokja2[$r->id_kel]->paud_sejenis = $r->lembaga;
            $dataPokja2[$r->id_kel]->tutor_paud_sejenis = $r->tutor;
        }

        $tb = DB::table('d_taman_bacaan_2026')
            ->where('id_kec', $idKec)->where('periode', 2026)->whereNull('deleted_at')
            ->selectRaw('id_kel, COUNT(*) AS total')
            ->groupBy('id_kel')->pluck('total', 'id_kel');

        foreach ($tb as $idKel => $total) {
            if (!$dataPokja2->has($idKel)) {
                $dataPokja2[$idKel] = (object) ['id_kel' => $idKel];
            }
            $dataPokja2[$idKel]->taman_bacaan = $total;
        }

        // ===== Pokja 3 (punya Pokja3Controller) =====
        $pokja3 = Pokja3Controller::getRekapData(2026, (int) $idKec);

        return view('bo.pages.dashboard', [
            'activeTab'   => request()->query('tab', $activeTab),
            'level'       => 'kelurahan',
            'kec'         => $kec,
            'baris'       => $baris,
            'kecamatan'   => collect(),
            'kolom'       => $kolom,
            'data'        => $data,
            'kolomPokja1' => $this->kolom('d_pokja_1_2026'),
            'dataPokja1'  => Pokja1::perKelurahan($idKec),
            'kolomPokja2' => $this->kolom('d_pokja_2_2026'),
            'dataPokja2'  => $dataPokja2,
            'kolomPokja3' => $pokja3['kolomPokja3'],
            'dataPokja3'  => $pokja3['dataPokja3'],
            'kolomPokja4' => $this->kolom('d_pokja_4_2026'),
            'dataPokja4'  => Pokja4Controller::getRekapData(2026, (int) $idKec),
        ]);
    }

    public function updateAgregat(Request $request)
    {
        $isTp = (int) $request->input('is_tp', 0) === 1;

        $request->validate([
            'id_pertanyaan' => 'required|integer',
            'id_kec'        => 'required|integer',
            'id_kel'        => $isTp ? 'nullable|integer|min:0' : 'required|integer|min:1',
            'nilai'         => 'required|numeric|min:0',
            'periode'       => 'nullable|integer',
        ]);

        $user        = $request->user();
        $isKecamatan = $user && !empty($user->id_kec) && empty($user->id_kel) && (int) $user->id_kec !== 32;
        $isKota      = $user && (
            Access::isSuperUser()
            || (empty($user->id_kel) && in_array((int) ($user->id_kec ?? 0), [0, 32], true))
        );

        if ($isTp) {
            $bolehTp = Access::isSuperUser()
                || ($isKecamatan && (int) $user->id_kec === (int) $request->id_kec)
                || ($isKota && (int) $request->id_kec === 32);

            abort_unless(
                $bolehTp,
                403,
                'Hanya akun berwenang yang dapat mengubah data TP PKK.'
            );
        }

        $pertanyaan = DB::table('m_pertanyaan_dashboard_2026')
            ->where('id', $request->id_pertanyaan)
            ->where('tb_dashboard', 'data_umum_2026')
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaan || $pertanyaan->is_disable, 422, 'Kolom tidak valid atau tidak dapat diubah');

        $kolom   = $pertanyaan->alias;
        $periode = (int) $request->input('periode', 2026);
        $idKec   = (int) $request->id_kec;
        $idKel   = $isTp ? null : (int) $request->id_kel;

        $q = DB::table('data_umum_2026')
            ->where('id_kec', $idKec)
            ->where('periode', $periode)
            ->when($isTp, fn ($q) => $q->whereNull('id_kel'), fn ($q) => $q->where('id_kel', $idKel));

        if ($q->exists()) {
            $q->update([
                $kolom       => (int) $request->nilai,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('data_umum_2026')->insert([
                'id_kec'     => $idKec,
                'id_kel'     => $idKel,
                'periode'    => $periode,
                $kolom       => (int) $request->nilai,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Data berhasil disimpan',
        ]);
    }

    public function storeDetail(Request $request)
    {
        $pertanyaan = DB::table('m_pertanyaan_dashboard_2026')
            ->where('id', $request->id_pertanyaan)
            ->where('tb_dashboard', 'data_umum_2026')
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaan || $pertanyaan->is_disable, 422, 'Kolom tidak valid atau tidak dapat diubah');

        if ($pertanyaan->alias === 'dasa_wisma') {
            $data = $request->validate([
                'id_kec' => 'required|integer',
                'id_kel' => 'required|integer|min:1',
                'nama'   => 'required|string|max:255',
                'rt'     => 'nullable|string|max:5',
                'rw'     => 'nullable|string|max:5',
                'alamat' => 'nullable|string',
            ]);

            DB::table('d_dasa_wisma_2026')->insert([
                ...$data,
                'periode'    => 2026,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json(['status' => 'success', 'message' => 'Data Dasa Wisma berhasil ditambahkan']);
        }

        // Kader Data Umum (anggota_tp_pkk_l/p, umum_l/p)
        // Kader Data Umum (anggota_tp_pkk_l/p, umum_l/p)
        $isTp        = (int) $request->input('is_tp', 0) === 1;
        $user        = $request->user();
        $isKecamatan = $user && !empty($user->id_kec) && empty($user->id_kel) && (int) $user->id_kec !== 32;
        $isKota      = $user && (
            Access::isSuperUser()
            || (empty($user->id_kel) && in_array((int) ($user->id_kec ?? 0), [0, 32], true))
        );

        if ($isTp) {
            $bolehTp = Access::isSuperUser()
                || ($isKecamatan && (int) $user->id_kec === (int) $request->id_kec)
                || ($isKota && (int) $request->id_kec === 32);

            abort_unless(
                $bolehTp,
                403,
                'Hanya akun berwenang yang dapat menambah kader TP PKK.'
            );
        }

        $jenisKader = preg_replace('/_[lp]$/', '', $pertanyaan->alias);
        $data = $request->validate([
            'id_kec'        => 'required|integer',
            'id_kel'        => $isTp ? 'nullable|integer|min:0' : 'required|integer|min:1',
            'nik'           => 'required|digits:16',
            'no_kk'         => 'nullable|digits:16',
            'nama'          => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'jabatan'       => 'nullable|string|max:100',
            'no_hp'         => 'nullable|string|max:20',
            'rt'            => 'nullable|string|max:5',
            'rw'            => 'nullable|string|max:5',
            'alamat'        => 'nullable|string',
        ]);

        $data['id_kel'] = $isTp ? null : (int) $data['id_kel'];

        DB::table('d_kader_2026')->insert([
            ...$data,
            'jenis_kader' => $jenisKader,
            'periode'     => 2026,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Data berhasil ditambahkan']);
    }

    public function updateDetail(Request $request, int $id)
    {
        if ($request->input('alias') === 'dasa_wisma') {
            $data = $request->validate([
                'nama'   => 'required|string|max:255',
                'rt'     => 'nullable|string|max:5',
                'rw'     => 'nullable|string|max:5',
                'alamat' => 'nullable|string',
            ]);

            DB::table('d_dasa_wisma_2026')->where('id', $id)->update([
                ...$data,
                'updated_at' => now(),
            ]);

            return response()->json(['status' => 'success', 'message' => 'Data Dasa Wisma berhasil diubah']);
        }

        $data = $request->validate([
            'nik'           => 'required|digits:16',
            'no_kk'         => 'nullable|digits:16',
            'nama'          => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:L,P',
            'jabatan'       => 'nullable|string|max:100',
            'no_hp'         => 'nullable|string|max:20',
            'rt'            => 'nullable|string|max:5',
            'rw'            => 'nullable|string|max:5',
            'alamat'        => 'nullable|string',
        ]);

        DB::table('d_kader_2026')->where('id', $id)->update([
            ...$data,
            'updated_at' => now(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Data berhasil diubah']);
    }

    public function destroyDetail(Request $request, int $id)
    {
        $tabel = $request->input('alias') === 'dasa_wisma' ? 'd_dasa_wisma_2026' : 'd_kader_2026';

        DB::table($tabel)->where('id', $id)->update([
            'deleted_at' => now(),
        ]);

        return response()->json(['status' => 'success', 'message' => 'Data berhasil dihapus']);
    }

    private function dataKelurahan(string $tabel, $idKec)
    {
        return DB::table($tabel)
            ->where('id_kec', $idKec)
            ->where('periode', 2026)
            ->whereNotNull('id_kel')
            ->get()
            ->keyBy('id_kel');
    }

    private function kolom(string $tbDashboard)
    {
        return DB::table('m_pertanyaan_dashboard_2026')
            ->where('tb_dashboard', $tbDashboard)
            ->whereNull('deleted_at')
            ->orderBy('urutan')->get();
    }
}