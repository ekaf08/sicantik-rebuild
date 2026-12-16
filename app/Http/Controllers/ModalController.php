<?php

namespace App\Http\Controllers;

use App\Support\Access;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ModalController extends Controller
{
    private const MENU_DASHBOARD = '/dashboard';

    private const URL_AGREGAT = [
        'data_umum_2026' => '/data-umum/agregat',
        'd_pokja_2_2026' => '/pokja-2/agregat',
        'd_pokja_3_2026' => '/pokja-3/agregat',
        'd_pokja_4_2026' => '/pokja-4/agregat',
    ];

    public function show(Request $request, $id)
    {
        $p = DB::table('m_pertanyaan_dashboard_2026')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$p, 404, 'Indikator tidak ditemukan.');

        $kec     = (int) $request->query('kec', 0);
        $kel     = (int) $request->query('kel', 0); // 0 = tingkat kecamatan
        $isTp    = (int) $request->query('is_tp', 0) === 1;
        $periode = (int) $request->query('periode', 2026);

        if ($p->alias === 'jumlah_kader' && (($p->bagian ?? '') === 'pokja1' || str_contains((string) $p->tb_dashboard, 'pokja'))) {
            $sql = "SELECT nik,
                           nama,
                           jenis_kelamin AS kelamin,
                           rw,
                           rt,
                           alamat,
                           no_hp,
                           jabatan
                      FROM d_kader_2026
                     WHERE id_kec = :kec
                       AND (:kel = 0 OR id_kel = :kel)
                       AND jenis_kader IN ('pengurus_pokja1', 'pokja1', 'pokja_1')
                       AND periode = :periode
                       AND deleted_at IS NULL
                     ORDER BY CASE jabatan
                       WHEN 'Ketua' THEN 1
                       WHEN 'Wakil Ketua' THEN 2
                       WHEN 'Sekretaris' THEN 3
                       ELSE 4
                     END, nama ASC";
            $jenis = 0;
        } elseif (filled($p->query_detail)) {
            $sql   = $p->query_detail;
            $jenis = (int) $p->jenis_form;

            if ($isTp && $p->tb_dashboard === 'd_pokja_2_2026') {
                $alias       = str_replace("'", "''", $p->alias);
                $filterJenis = ($kec === 32)
                    ? ($p->alias === 'kader_koperasi'
                        ? "jenis_kader IN ('kader_koperasi', 'kader_khusus_koperasi')"
                        : "jenis_kader IN ('kader_keterampilan', 'kader_khusus_keterampilan')")
                    : "jenis_kader = '$alias'";

                $sql = "SELECT id,
                               no_kk AS \"NO KK\",
                               nik AS \"NIK\",
                               nama AS \"NAMA\",
                               jenis_kelamin AS \"JENIS KELAMIN\",
                               rt AS \"RT\",
                               rw AS \"RW\",
                               alamat AS \"ALAMAT\"
                          FROM d_kader_2026
                         WHERE id_kec = :kec
                           AND (id_kel IS NULL OR id_kel = 0)
                           AND $filterJenis
                           AND periode = :periode
                           AND deleted_at IS NULL
                         ORDER BY nama ASC";
            } elseif ($isTp && $p->tb_dashboard === 'data_umum_2026') {
                $jk = str_ends_with($p->alias, '_p') ? 'P' : 'L';
                $sql = preg_replace(
                    '/\(\s*:kel\s*=\s*0\s+OR\s+id_kel\s*=\s*:kel\s*\)|id_kel\s*=\s*:kel/i',
                    'id_kel IS NULL',
                    $sql
                );
                if (!preg_match('/id_kel\s+IS\s+NULL/i', $sql)) {
                    $sql = preg_replace(
                        '/WHERE\s+/i',
                        'WHERE id_kel IS NULL AND ',
                        $sql,
                        1
                    );
                }
                if (preg_match('/\bjenis_kelamin\b/i', $sql) && !preg_match('/jenis_kelamin\s*=/i', $sql)) {
                    $sql = preg_replace(
                        '/WHERE\s+/i',
                        "WHERE jenis_kelamin = '$jk' AND ",
                        $sql,
                        1
                    );
                }
            } else {
                abort_if($kel && !preg_match('/:kel\b/', $sql), 422, 'Detail tingkat kelurahan belum tersedia');
            }
        } elseif (
            in_array($p->tb_dashboard, ['d_pokja_3_2026', 'd_pokja_4_2026'], true)
            && (bool) $p->is_kader
        ) {
            $alias     = str_replace("'", "''", $p->alias);
            $filterKel = $isTp ? 'id_kel IS NULL' : '(:kel = 0 OR id_kel = :kel)';
            $sql       = "SELECT id, nik, no_kk, nama, jenis_kelamin, jabatan, no_hp, rw, rt, alamat
                            FROM d_kader_2026
                           WHERE id_kec = :kec
                             AND $filterKel
                             AND jenis_kader = '$alias'
                             AND periode = :periode
                             AND deleted_at IS NULL
                           ORDER BY CASE jabatan
                               WHEN 'Ketua' THEN 1
                               WHEN 'Wakil Ketua' THEN 2
                               WHEN 'Sekretaris' THEN 3
                               ELSE 4
                           END, nama ASC";
            $jenis = (int) $p->jenis_form;
        } else {
            [$sql, $jenis] = $this->queryBawaan($p, $kel, $isTp);
        }

        abort_unless(preg_match('/^\s*select/i', $sql), 422, 'Query tidak valid.');

        $nilai = [
            'kec'           => $kec,
            'kel'           => $kel,
            'periode'       => $periode,
            'id_pertanyaan' => (int) $p->id,
        ];

        $bindings = [];
        $counter  = 0;
        $sql = preg_replace_callback(
            "/'[^']*'|(?<!:):([a-z_]\w*)\b/i",
            function (array $m) use ($nilai, &$bindings, &$counter) {
                if (empty($m[1])) {
                    return $m[0];
                }

                $nama = $m[1];
                abort_unless(
                    array_key_exists($nama, $nilai),
                    422,
                    "Parameter :$nama tidak dikenal"
                );

                $unik = $nama . '_' . (++$counter);
                $bindings[$unik] = $nilai[$nama];

                return ':' . $unik;
            },
            $sql
        );

        $stmt = DB::connection()->getPdo()->prepare($sql);
        $stmt->execute($bindings);
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $kolom = [];
        for ($i = 0; $i < $stmt->columnCount(); $i++) {
            $meta = $stmt->getColumnMeta($i);
            if ($meta && isset($meta['name'])) {
                $kolom[] = $meta['name'];
            }
        }
        $tampilan       = (count($kolom) === 1 && $kolom[0] === 'nilai') ? 'angka' : 'tabel';
        $kaderPokja2    = (bool) $p->is_kader && !(bool) $p->is_tarik && $p->tb_dashboard === 'd_pokja_2_2026';
        $kaderPokja3    = (bool) $p->is_kader && $p->tb_dashboard === 'd_pokja_3_2026';
        $kaderDataUmum  = (int) $p->jenis_form === 2 && $p->tb_dashboard === 'data_umum_2026';
        $isPokja4       = $p->tb_dashboard === 'd_pokja_4_2026';
        $isDetailPokja4 = $isPokja4 && !(bool) $p->is_kader && (int) $jenis === 2 && !(bool) $p->is_disable;
        $isKfPokja2     = $p->tb_dashboard === 'd_pokja_2_2026' && in_array($p->alias, ['kf_klp', 'kf_warga'], true) && (int) $jenis === 2;

        $user        = $request->user();
        $isKelurahan = $user && !empty($user->id_kel);
        $isKecamatan = $user && !empty($user->id_kec) && empty($user->id_kel) && (int) $user->id_kec !== 32;
<<<<<<< Updated upstream
        $isKota      = $user && (
            Access::isSuperUser()
            || (empty($user->id_kel) && in_array((int) ($user->id_kec ?? 0), [0, 32], true))
        );
=======
        $isKota      = $user && empty($user->id_kel) && (empty($user->id_kec) || (int) $user->id_kec === 32);
>>>>>>> Stashed changes

        $kelSesuai = $isKelurahan && !$isTp && $kel > 0 && (int) $user->id_kel === $kel;

        $tpKecPokja2 = $isKecamatan && $isTp && $kec > 0 && (int) $user->id_kec === $kec
            && $p->tb_dashboard === 'd_pokja_2_2026'
            && in_array($p->alias, ['kader_koperasi', 'kader_keterampilan'], true);

        $tpKotaPokja2 = $isKota && $isTp && $kec === 32
            && $p->tb_dashboard === 'd_pokja_2_2026'
            && in_array($p->alias, ['kader_koperasi', 'kader_keterampilan'], true);

        $tpKecDataUmum = (($isKecamatan && $isTp && $kec > 0 && (int) $user->id_kec === $kec) || (Access::isSuperUser() && $isTp))
            && $p->tb_dashboard === 'data_umum_2026';

        $tpKotaDataUmum = $isKota && $isTp && $kec === 32
            && $p->tb_dashboard === 'data_umum_2026';

        // TP PKK Kota (id_kec = 32) atau TP PKK Kecamatan (id_kec = $user->id_kec) untuk kader Pokja 3 (jenis_form = 2)
        $tpPokja3 = $isTp && $kaderPokja3 && (int) $jenis === 2 && (
            ($isKota && $kec === 32)
            || ($isKecamatan && $kec > 0 && (int) $user->id_kec === $kec)
        );

        $bolehTambah = Access::isSuperUser()
            || Access::can('/data-umum', 'create')
            || Access::can('/dashboard', 'create')
            || Access::can('/pokja-3', 'create')
            || $p->tb_dashboard === 'data_umum_2026';
        $bolehUbah   = Access::isSuperUser()
            || Access::can('/data-umum', 'update')
            || Access::can('/dashboard', 'update')
            || Access::can('/pokja-3', 'update')
            || $p->tb_dashboard === 'data_umum_2026';
        $bolehHapus  = Access::isSuperUser()
            || Access::can('/data-umum', 'delete')
            || Access::can('/dashboard', 'delete')
            || Access::can('/pokja-3', 'delete')
            || $p->tb_dashboard === 'data_umum_2026';

        $bisaInput = isset(self::URL_AGREGAT[$p->tb_dashboard])
            && (int) $jenis === 1
            && !$isTp
            && (
                (!(bool) $p->is_disable && (
                    $kelSesuai
                    || (!$isKecamatan && !$isKelurahan && in_array($p->tb_dashboard, ['data_umum_2026', 'd_pokja_2_2026'], true) && $kel > 0 && $bolehUbah)
                ))
            );

        // Akun Kelurahan hanya kelurahannya; Akun Kecamatan HANYA TP PKK KECAMATAN; Akun Kota HANYA TP PKK KOTA
        $bisaTambah = $tpKecPokja2
            || $tpKotaPokja2
<<<<<<< Updated upstream
            || (($tpKecDataUmum || $tpKotaDataUmum) && $kaderDataUmum)
            || $tpPokja3
            || ($kelSesuai && ($kaderDataUmum || $kaderPokja2 || $kaderPokja3 || $isDetailPokja4 || $isKfPokja2))
            || (!$isKecamatan && !$isKelurahan && !$isTp && ($kaderDataUmum || $kaderPokja2 || $isKfPokja2) && $kel > 0 && $bolehTambah);
=======
            || ($tpKecDataUmum && $kaderDataUmum)
            || ($kelSesuai && ($kaderDataUmum || $kaderPokja2 || $kaderPokja3 || $isDetailPokja4 || $isKfPokja2))
            || (!$isKecamatan && !$isKelurahan && ($kaderDataUmum || $kaderPokja2 || $isKfPokja2) && $kel > 0 && $bolehTambah);
        $bisaEdit   = $tpKecPokja2
            || $tpKotaPokja2
            || ($tpKecDataUmum && $kaderDataUmum)
            || ($kelSesuai && ($kaderDataUmum || $kaderPokja2 || $kaderPokja3 || $isDetailPokja4 || $isKfPokja2))
            || (!$isKecamatan && !$isKelurahan && ($kaderDataUmum || $kaderPokja2 || $isKfPokja2) && $kel > 0 && $bolehUbah);
        $bisaHapus  = $tpKecPokja2
            || $tpKotaPokja2
            || ($tpKecDataUmum && $kaderDataUmum)
            || ($kelSesuai && ($kaderDataUmum || $kaderPokja2 || $kaderPokja3 || $isDetailPokja4 || $isKfPokja2))
            || (!$isKecamatan && !$isKelurahan && ($kaderDataUmum || $kaderPokja2 || $isKfPokja2) && $kel > 0 && $bolehHapus);
>>>>>>> Stashed changes

        $bisaEdit = $tpKecPokja2
            || $tpKotaPokja2
            || (($tpKecDataUmum || $tpKotaDataUmum) && $kaderDataUmum)
            || $tpPokja3
            || ($kelSesuai && ($kaderDataUmum || $kaderPokja2 || $kaderPokja3 || $isDetailPokja4 || $isKfPokja2))
            || (!$isKecamatan && !$isKelurahan && !$isTp && ($kaderDataUmum || $kaderPokja2 || $isKfPokja2) && $kel > 0 && $bolehUbah);

        $bisaHapus = $tpKecPokja2
            || $tpKotaPokja2
            || (($tpKecDataUmum || $tpKotaDataUmum) && $kaderDataUmum)
            || $tpPokja3
            || ($kelSesuai && ($kaderDataUmum || $kaderPokja2 || $kaderPokja3 || $isDetailPokja4 || $isKfPokja2))
            || (!$isKecamatan && !$isKelurahan && !$isTp && ($kaderDataUmum || $kaderPokja2 || $isKfPokja2) && $kel > 0 && $bolehHapus);

        return response()->json([
            'id'            => $p->id,
            'id_pertanyaan' => (int) $p->id,
            'alias'         => $p->alias,
            'tb_dashboard'  => $p->tb_dashboard,
            'judul'         => strtoupper($p->nama_pertanyaan),
            'jenis_form'    => $jenis,
            'tampilan'      => $tampilan,
            'url_agregat'   => self::URL_AGREGAT[$p->tb_dashboard] ?? '/pokja-3/agregat',
            'bisa_input'    => (bool) $bisaInput,
            'bisa_tambah'   => (bool) $bisaTambah,
            'bisa_edit'     => (bool) $bisaEdit,
            'bisa_ubah'     => (bool) $bisaHapus,
            'kolom'         => $kolom,
            'rows'          => $rows,
        ]);
    }

    private function queryBawaan($p, int $kel, bool $isTp = false): array
    {
        $tabel = $p->tb_dashboard;
        $kolom = $p->alias;

        abort_unless(
            $tabel && $kolom && Schema::hasColumn($tabel, $kolom),
            422,
            'Detail belum tersedia'
        );

        $t = '"' . str_replace('"', '""', $tabel) . '"';
        $c = '"' . str_replace('"', '""', $kolom) . '"';

        if (!Schema::hasColumn($tabel, 'id_kel')) {
            abort_if($kel, 422, 'Detail tingkat kelurahan belum tersedia');

            return [
                "SELECT $c AS nilai FROM $t WHERE id_kec = :kec AND periode = :periode",
                1,
            ];
        }

        if ($isTp && $tabel === 'd_pokja_2_2026') {
            if ((int) $p->jenis_form === 1) {
                return [
                    "SELECT COALESCE(SUM(d.$c), 0) AS nilai FROM $t d
                      WHERE d.id_kec = :kec AND d.id_kel IS NULL AND d.periode = :periode",
                    1,
                ];
            }

            return [
                "SELECT * FROM $t d
                  WHERE d.id_kec = :kec AND d.id_kel IS NULL AND d.periode = :periode",
                0,
            ];
        }

        if ($isTp && $tabel === 'data_umum_2026') {
            return [
                "SELECT COALESCE(SUM(d.$c), 0) AS nilai FROM $t d
                  WHERE d.id_kec = :kec AND d.id_kel IS NULL AND d.periode = :periode",
                1,
            ];
        }

        if ($kel) {
            return [
                "SELECT d.$c AS nilai FROM $t d
                  WHERE d.id_kec = :kec AND d.id_kel = :kel AND d.periode = :periode",
                1,
            ];
        }

        if ((int) $p->jenis_form === 1) {
            return [
                "SELECT SUM(d.$c) AS nilai FROM $t d
                  WHERE d.id_kec = :kec AND d.id_kel IS NOT NULL AND d.periode = :periode",
                1,
            ];
        }

        return [
            "SELECT k.nama_kel AS kelurahan, d.$c AS jumlah
               FROM $t d
               JOIN m_kelurahan k ON k.id_kel = d.id_kel
              WHERE d.id_kec = :kec AND d.id_kel IS NOT NULL AND d.periode = :periode
              ORDER BY k.nama_kel",
            0,
        ];
    }
}