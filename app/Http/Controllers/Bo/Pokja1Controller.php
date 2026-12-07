<?php

namespace App\Http\Controllers\Bo;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class Pokja1Controller extends Controller
{
    private function getUserRole()
    {
        $user = Auth::user();
        $isKelurahan = !empty($user->id_kel);
        $isKecamatan = empty($user->id_kel) && !empty($user->id_kec) && (int) $user->id_kec !== 32;
        $isKota      = !$isKelurahan && !$isKecamatan;

        return (object) [
            'user'    => $user,
            'is_kota' => $isKota,
            'is_kec'  => $isKecamatan,
            'is_kel'  => $isKelurahan,
        ];
    }

    /**
     * Aturan TAMBAH data:
     * - Kota: bisa tambah di semua wilayah
     * - Kecamatan: tidak bisa (terkunci)
     * - Kelurahan: hanya bisa tambah di kelurahannya sendiri
     */
    private function bolehTambahWilayah($role, $idKec, $idKel): bool
    {
        // Kota: terbuka untuk semua wilayah
        if ($role->is_kota) {
            return true;
        }

        // Kecamatan: terkunci (hanya lihat)
        if ($role->is_kec) {
            return false;
        }

        if ($role->is_kel) {
            return is_numeric($idKel) && (int) $idKel > 0 && (int) $role->user->id_kel === (int) $idKel;
        }

        return false;
    }

    /**
     * Aturan EDIT & HAPUS data:
     * - Kota: bisa edit & hapus di semua wilayah
     * - Kecamatan: tidak bisa (terkunci)
     * - Kelurahan: hanya bisa edit & hapus di kelurahannya sendiri
     */
    private function bolehEditHapusWilayah($role, $idKec, $idKel): bool
    {
        // Kota: terbuka untuk semua wilayah
        if ($role->is_kota) {
            return true;
        }

        // Kecamatan: terkunci (hanya lihat)
        if ($role->is_kec) {
            return false;
        }

        if ($role->is_kel) {
            return is_numeric($idKel) && (int) $idKel > 0 && (int) $role->user->id_kel === (int) $idKel;
        }

        return false;
    }

    public function detail(Request $request)
    {
        $role      = $this->getUserRole();
        $flagKolom = (string) $request->flag_kolom;
        $tipe      = $request->tipe;
        $idKec     = (int) $request->kec;
        $idKel     = $request->kel;
        $tahun     = (int) ($request->tahun ?: 2026);

        $namaKec = DB::table('m_kecamatan')->where('id_kec', $idKec)->value('nama_kec') ?? '-';
        $namaKel = (!empty($idKel) && is_numeric($idKel) && (int) $idKel > 0)
            ? (DB::table('m_kelurahan')->where('id_kel', $idKel)->value('nama_kel') ?? '-')
            : ((int) $idKec === 32 ? 'TP PKK KOTA' : 'TP PKK KECAMATAN');

        // 1. KADER POKJA 1 (tabel kader_pokja_1_2026)
        if ($tipe === 'kader') {
            $q = DB::table('kader_pokja_1_2026 as k')
                ->whereNull('k.deleted_at')
                ->where(function ($sub) use ($tahun) {
                    $sub->where('k.periode', $tahun)->orWhereNull('k.periode');
                })
                ->whereNotNull('k.nik')
                ->whereNotNull('k.jenis_kelamin')
                ->where('k.id_kec', $idKec);

            if (!empty($idKel) && is_numeric($idKel) && (int) $idKel > 0) {
                $q->where('k.id_kel', (int) $idKel);
            } elseif ($idKel === 'tp_pkk') {
                $q->where(function ($sub) {
                    $sub->whereNull('k.id_kel')->orWhere('k.id_kel', 0);
                });
            }

            $rows = $q->select(
                'k.id',
                'k.nik',
                'k.nama',
                'k.jenis_kelamin as kelamin',
                'k.rw',
                'k.rt',
                'k.alamat',
                'k.no_hp',
                'k.jabatan',
                'k.nik as nik_asli',
                'k.no_kk as no_kk_asli'
            )->orderByDesc('k.id')->get();

            $rows->transform(function ($r) {
                $r->nik = $r->nik ? substr($r->nik, 0, 2) . str_repeat('X', max(0, strlen($r->nik) - 2)) : '-';
                return $r;
            });

            $kolom = ['id', 'nik', 'nama', 'kelamin', 'rw', 'rt', 'alamat', 'no_hp', 'jabatan'];
            $judul = 'JUMLAH KADER POKJA I';
        }

        // 2A. VOLUME KISAK (tabel kisak_pokja1)
        elseif ($flagKolom === 'kisak' && $tipe === 'volume') {
            $q = DB::table('kisak_pokja1')
                ->whereNull('deleted_at')
                ->where(function ($sub) use ($tahun) {
                    $sub->whereYear('tgl_kegiatan', $tahun)->orWhereNull('tgl_kegiatan');
                })
                ->where(function ($sub) use ($idKec, $namaKec) {
                    $sub->where('id_kec', $idKec)
                        ->orWhere(function ($sub2) use ($namaKec) {
                            $sub2->where(function ($w) {
                                    $w->whereNull('id_kec')->orWhere('id_kec', 0);
                                 })
                                 ->whereRaw('UPPER(TRIM(nama_kec)) = ?', [strtoupper(trim($namaKec))]);
                        });
                });

            if (!empty($idKel) && is_numeric($idKel) && (int) $idKel > 0) {
                $q->where('id_kel', (int) $idKel);
            } elseif ($idKel === 'tp_pkk') {
                $q->where(function ($sub) {
                    $sub->whereNull('id_kel')->orWhere('id_kel', 0);
                });
            }

            $rows = $q->select(
                'id',
                'tgl_kegiatan as tanggal',
                'tempat as tempat_pelaksanaan',
                'materi as judul_materi',
                'tgl_kegiatan as tanggal_asli'
            )->orderByDesc('tgl_kegiatan')->get();

            $kolom = ['id', 'tanggal', 'tempat_pelaksanaan', 'judul_materi'];
            $judul = 'DATA KISAK';
        }

        // 2. VOLUME (tabel m_lotus untuk semua kegiatan Pokja I)
        elseif ($tipe === 'volume') {
            $q = DB::table('m_lotus')
                ->whereNull('deleted_at')
                ->where(function ($sub) use ($tahun) {
                    $sub->where('tahun', $tahun)->orWhereNull('tahun');
                })
                ->whereRaw('LOWER(TRIM(flag_kolom)) = ?', [strtolower(trim($flagKolom))])
                ->where(function ($sub) use ($idKec, $namaKec) {
                    $sub->where('id_kec', $idKec)
                        ->orWhere(function ($sub2) use ($namaKec) {
                            $sub2->where(function ($w) {
                                    $w->whereNull('id_kec')->orWhere('id_kec', 0);
                                 })
                                 ->whereRaw('UPPER(TRIM(nama_kec)) = ?', [strtoupper(trim($namaKec))]);
                        });
                });

            if (!empty($idKel) && is_numeric($idKel) && (int) $idKel > 0) {
                $q->where('id_kel', (int) $idKel);
            } elseif ($idKel === 'tp_pkk') {
                $q->where(function ($sub) {
                    $sub->whereNull('id_kel')->orWhere('id_kel', 0);
                });
            }

            $rows = $q->select(
                'id',
                'name as nama',
                'alamat',
                'nama_kec as kecamatan',
                'nama_kel as kelurahan',
                'rw',
                'tahap'
            )->orderByDesc('id')->get();

            $kolom = ['id', 'nama', 'alamat', 'kecamatan', 'kelurahan', 'rw', 'tahap'];
            $judul = strtoupper("{$flagKolom} {$tipe}");
        }

        // 3A. JUMLAH KISAK (tabel tarikan ibu_hamil_resiko - read only)
        elseif ($flagKolom === 'kisak' && $tipe === 'peserta') {
            $q = DB::table('ibu_hamil_resiko')
                ->whereRaw('UPPER(TRIM(kecamatan)) = ?', [strtoupper(trim($namaKec))]);

            if (!empty($idKel) && is_numeric($idKel) && (int) $idKel > 0) {
                $q->whereRaw('UPPER(TRIM(kelurahan)) = ?', [strtoupper(trim($namaKel))]);
            } elseif ($idKel === 'tp_pkk') {
                $q->where(function ($sub) {
                    $sub->whereNull('kelurahan')->orWhereRaw("TRIM(kelurahan) = ''");
                });
            }

            $rows = $q->select(
                DB::raw('0 as id'),
                'nik',
                'namalengkap as nama',
                'tgl_lahir as tanggal_lahir',
                'resiko',
                'tanggalperkiraan as tanggal_perkiraan',
                'alamat',
                'kelurahan',
                'kecamatan'
            )->orderBy('namalengkap')->get();

            $rows->transform(function ($r) {
                $r->nik = $r->nik ? substr($r->nik, 0, 2) . str_repeat('X', max(0, strlen($r->nik) - 2)) : '-';
                return $r;
            });

            $kolom = ['id', 'nik', 'nama', 'tanggal_lahir', 'resiko', 'tanggal_perkiraan', 'alamat', 'kelurahan', 'kecamatan'];
            $judul = 'DETAIL BUMIL RESTI';
        }

        // 3B. PESERTA (tabel peserta_lotus)
        else {
            $q = DB::table('peserta_lotus')
                ->whereNull('deleted_at')
                ->where(function ($sub) use ($tahun) {
                    $sub->where('tahun', $tahun)->orWhereNull('tahun');
                })
                ->whereRaw('LOWER(TRIM(flag_kolom)) = ?', [strtolower(trim($flagKolom))])
                ->where(function ($sub) use ($idKec, $namaKec) {
                    $sub->where('id_kec', $idKec)
                        ->orWhere(function ($sub2) use ($namaKec) {
                            $sub2->where(function ($w) {
                                    $w->whereNull('id_kec')->orWhere('id_kec', 0);
                                 })
                                 ->whereRaw('UPPER(TRIM(nama_kec)) = ?', [strtoupper(trim($namaKec))]);
                        });
                });

            if (!empty($idKel) && is_numeric($idKel) && (int) $idKel > 0) {
                $q->where('id_kel', (int) $idKel);
            } elseif ($idKel === 'tp_pkk') {
                $q->where(function ($sub) {
                    $sub->whereNull('id_kel')->orWhere('id_kel', 0);
                });
            }

            $rows = $q->select(
                'id',
                'no_kk',
                'nik',
                'nama',
                'nik_pendamping',
                'nama_pendamping',
                'pendamping',
                'alamat',
                'nama_kec as kecamatan',
                'nama_kel as kelurahan',
                'rw',
                'rt',
                'tahun',
                'tahap',
                'nik as nik_asli',
                'no_kk as no_kk_asli',
                'nik_pendamping as nik_pendamping_asli',
                'hubungan_keluarga'
            )->orderByDesc('id')->get();

            $rows->transform(function ($r) {
                $r->nik            = $r->nik ? substr($r->nik, 0, 2) . str_repeat('X', max(0, strlen($r->nik) - 2)) : '-';
                $r->no_kk          = $r->no_kk ? substr($r->no_kk, 0, 2) . str_repeat('X', max(0, strlen($r->no_kk) - 2)) : '-';
                $r->nik_pendamping = $r->nik_pendamping ? substr($r->nik_pendamping, 0, 2) . str_repeat('X', max(0, strlen($r->nik_pendamping) - 2)) : '-';
                return $r;
            });

            $kolom = ['id', 'no_kk', 'nik', 'nama', 'nik_pendamping', 'nama_pendamping', 'pendamping', 'alamat', 'kecamatan', 'kelurahan', 'rw', 'rt', 'tahun', 'tahap'];
            $judul = strtoupper("{$flagKolom} {$tipe}");
        }

        $isTarikan     = ($flagKolom === 'kisak' && $tipe === 'peserta');
        $bisaTambah    = !$isTarikan && $this->bolehTambahWilayah($role, $idKec, $idKel);
        $bisaEditHapus = !$isTarikan && $this->bolehEditHapusWilayah($role, $idKec, $idKel);

        return response()->json([
            'judul'       => $judul,
            'tampilan'    => 'tabel',
            'kolom'       => $kolom,
            'rows'        => $rows,
            'bisa_tambah' => $bisaTambah,
            'bisa_edit'   => $bisaEditHapus,
            'bisa_ubah'   => $bisaEditHapus,
            'is_tarikan'  => $isTarikan,
            'is_kota'     => $role->is_kota,
            'pokja1_meta' => [
                'nama_kec'      => $namaKec,
                'nama_kel'      => $namaKel,
                'flag_kolom'    => $flagKolom,
                'tipe'          => $tipe,
                'pertanyaan_id' => $request->pertanyaan_id,
            ],
        ]);
    }

    public function storeKader(Request $request)
    {
        $validated = $request->validate([
            'id_pertanyaan' => 'required|integer',
            'id_kec'        => 'required|integer',
            'id_kel'        => 'required|integer|min:0',
            'is_tp'         => 'nullable|integer|in:0,1',
            'periode'       => 'nullable|integer',
            'nik'           => 'required|digits:16',
            'no_kk'         => 'nullable|string|max:20',
            'nama'          => 'required|string|max:255',
            'no_hp'         => 'nullable|string|max:20',
            'alamat'        => 'nullable|string',
            'rw'            => 'nullable|string|max:10',
            'rt'            => 'nullable|string|max:10',
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'jabatan'       => ['required', Rule::in(['Ketua', 'Wakil Ketua', 'Sekretaris', 'Anggota'])],
        ]);

        $idKec   = (int) $validated['id_kec'];
        $idKel   = (int) $validated['id_kel'];
        $periode = (int) ($validated['periode'] ?: 2026);
        $isTp    = (int) ($validated['is_tp'] ?? 0) === 1 && $idKel === 0;

        $pertanyaan = DB::table('m_pertanyaan_dashboard_2026')
            ->where('id', $validated['id_pertanyaan'])
            ->whereIn('tb_dashboard', ['d_pokja_3_2026', 'd_pokja_2_2026'])
            ->where('is_kader', true)
            ->whereIn('jenis_form', [1, 2])
            ->where(fn ($q) => $q->whereNull('is_disable')->orWhere('is_disable', false))
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaan, 422, 'Indikator kader tidak valid.');

        $jenisKader = $pertanyaan->alias;

        if ($isTp) {
            $bolehPokja2 = $pertanyaan->tb_dashboard === 'd_pokja_2_2026'
                && in_array($jenisKader, ['kader_koperasi', 'kader_keterampilan'], true);
            $bolehPokja3 = $pertanyaan->tb_dashboard === 'd_pokja_3_2026';

            abort_unless($bolehPokja2 || $bolehPokja3, 422, 'Indikator ini tidak tersedia untuk TP PKK.');

            $this->cekAksesKaderTp($idKec, $pertanyaan->tb_dashboard);
        } else {
            abort_unless($idKel > 0 && $this->wilayahValid($idKec, $idKel), 422, 'Kelurahan tidak sesuai dengan kecamatan.');
            $this->cekAksesWilayah($idKec, $idKel);
        }

        $idKelSimpan = $isTp ? null : $idKel;

        try {
            DB::transaction(function () use ($validated, $idKec, $periode, $jenisKader, $pertanyaan, $idKelSimpan) {
                DB::table('d_kader_2026')->insert([
                    'id_kec'        => $idKec,
                    'id_kel'        => $idKelSimpan,
                    'periode'       => $periode,
                    'jenis_kader'   => $jenisKader,
                    'nik'           => $validated['nik'],
                    'nama'          => $validated['nama'],
                    'jenis_kelamin' => $validated['jenis_kelamin'],
                    'no_kk'         => $validated['no_kk'] ?? null,
                    'rw'            => $validated['rw'] ?? null,
                    'rt'            => $validated['rt'] ?? null,
                    'alamat'        => $validated['alamat'] ?? null,
                    'no_hp'         => $validated['no_hp'] ?? null,
                    'jabatan'       => $validated['jabatan'],
                    'nama_role'     => $pertanyaan->nama_pertanyaan,
                    'created_by'    => Auth::id(),
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);

                if ($idKelSimpan !== null) {
                    $this->syncJumlahKader($idKec, $idKelSimpan, $periode, $jenisKader);
                }
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'NIK tersebut sudah terdaftar pada kategori kader ini di periode ' . $periode . '.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Data kader berhasil ditambahkan.',
        ]);
    }

    public function destroyKader($id)
    {
        $kader = DB::table('d_kader_2026')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$kader, 404, 'Data kader tidak ditemukan.');

        $pertanyaan = DB::table('m_pertanyaan_dashboard_2026')
            ->whereIn('tb_dashboard', ['d_pokja_3_2026', 'd_pokja_2_2026'])
            ->where('is_kader', true)
            ->whereNull('deleted_at')
            ->where('alias', $kader->jenis_kader)
            ->first();

        abort_unless((bool) $pertanyaan, 422, 'Data ini bukan kader yang valid.');

        if (is_null($kader->id_kel)) {
            $this->cekAksesKaderTp((int) $kader->id_kec, $pertanyaan->tb_dashboard);
        } else {
            $this->cekAksesWilayah((int) $kader->id_kec, (int) $kader->id_kel);
        }

        DB::transaction(function () use ($kader) {
            DB::table('d_kader_2026')
                ->where('id', $kader->id)
                ->update([
                    'deleted_by' => Auth::id(),
                    'deleted_at' => now(),
                ]);

            if (!empty($kader->id_kel)) {
                $this->syncJumlahKader((int) $kader->id_kec, (int) $kader->id_kel, (int) $kader->periode, $kader->jenis_kader);
            }
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Data kader berhasil dihapus.',
        ]);
    }

    public function updateKader(Request $request, $id)
    {
        $validated = $request->validate([
            'nik'           => 'required|digits:16',
            'no_kk'         => 'nullable|string|max:20',
            'nama'          => 'required|string|max:255',
            'no_hp'         => 'nullable|string|max:20',
            'alamat'        => 'nullable|string',
            'rw'            => 'nullable|string|max:10',
            'rt'            => 'nullable|string|max:10',
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'jabatan'       => ['required', Rule::in(['Ketua', 'Wakil Ketua', 'Sekretaris', 'Anggota'])],
        ]);

        $kader = DB::table('d_kader_2026')
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$kader, 404, 'Data kader tidak ditemukan.');

        $pertanyaan = DB::table('m_pertanyaan_dashboard_2026')
            ->whereIn('tb_dashboard', ['d_pokja_3_2026', 'd_pokja_2_2026'])
            ->where('is_kader', true)
            ->whereNull('deleted_at')
            ->where('alias', $kader->jenis_kader)
            ->first();

        abort_unless((bool) $pertanyaan, 422, 'Data ini bukan kader yang valid.');

        if (is_null($kader->id_kel)) {
            $this->cekAksesKaderTp((int) $kader->id_kec, $pertanyaan->tb_dashboard);
        } else {
            $this->cekAksesWilayah((int) $kader->id_kec, (int) $kader->id_kel);
        }

        try {
            DB::table('d_kader_2026')->where('id', $kader->id)->update([
                'nik'           => $validated['nik'],
                'nama'          => $validated['nama'],
                'jenis_kelamin' => $validated['jenis_kelamin'],
                'no_kk'         => $validated['no_kk'] ?? null,
                'rw'            => $validated['rw'] ?? null,
                'rt'            => $validated['rt'] ?? null,
                'alamat'        => $validated['alamat'] ?? null,
                'no_hp'         => $validated['no_hp'] ?? null,
                'jabatan'       => $validated['jabatan'],
                'updated_at'    => now(),
            ]);
        } catch (QueryException $e) {
            if ($e->getCode() === '23505') {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'NIK tersebut sudah terdaftar pada kategori kader ini di periode ' . $kader->periode . '.',
                ], 422);
            }
            throw $e;
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Data kader berhasil diperbarui.',
        ]);
    }

    public function updateAgregat(Request $request)
    {
        $validated = $request->validate([
            'id_pertanyaan' => 'required|integer',
            'id_kec'        => 'required|integer',
            'id_kel'        => 'required|integer|min:1',
            'periode'       => 'nullable|integer',
            'nilai'         => 'required|integer|min:0|max:2147483647',
        ]);

        $periode = (int) ($validated['periode'] ?: 2026);

        abort_unless($this->wilayahValid($validated['id_kec'], $validated['id_kel']), 422, 'Kelurahan tidak sesuai dengan kecamatan.');
        $this->cekAksesWilayah((int) $validated['id_kec'], (int) $validated['id_kel']);

        $pertanyaan = DB::table('m_pertanyaan_dashboard_2026')
            ->where('id', $validated['id_pertanyaan'])
            ->where('tb_dashboard', 'd_pokja_3_2026')
            ->where(fn ($q) => $q->whereNull('is_kader')->orWhere('is_kader', false))
            ->whereIn('jenis_form', [1, 2])
            ->where(fn ($q) => $q->whereNull('is_disable')->orWhere('is_disable', false))
            ->whereNull('deleted_at')
            ->first();

        abort_if(!$pertanyaan, 422, 'Indikator Pokja 3 tidak valid.');

        $kolom = $pertanyaan->alias;
        abort_unless(Schema::hasColumn('d_pokja_3_2026', $kolom), 422, 'Kolom target tidak ditemukan.');

        $this->upsertPokja3($validated['id_kec'], $validated['id_kel'], $periode, [$kolom => $validated['nilai']]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Data berhasil diperbarui.',
        ]);
    }

    private function cekAksesKaderTp(int $idKec, string $tbDashboard): void
    {
        $user = Auth::user();
        abort_if(!$user, 401, 'Unauthenticated.');
        abort_if(!empty($user->id_kel), 403, 'Akun kelurahan tidak dapat mengelola data TP PKK Kota/Kecamatan.');

        $isKota = Access::isSuperUser() || (int) ($user->id_kec ?? 0) === 32;
        abort_if(!$isKota, 403, 'Hanya user tingkat Kota yang dapat mengelola data TP PKK.');

        if ($tbDashboard === 'd_pokja_3_2026') {
            abort_if($idKec !== 32, 403, 'CRUD kader TP PKK Pokja 3 hanya diizinkan pada baris TP PKK KOTA.');

            return;
        }

        // Khusus kader TP PKK Pokja 2 tingkat kecamatan
        $kecAda = DB::table('m_kecamatan')->where('id_kec', $idKec)->exists();
        abort_unless($kecAda, 422, 'Kecamatan tidak valid.');
    }

    private function cekAksesWilayah(int $idKec, int $idKel): void
    {
        $user = auth()->user();
        abort_if(!$user, 401, 'Unauthenticated.');

        // Kelurahan: hanya kelurahannya sendiri
        if (!empty($user->id_kel)) {
            abort_if((int) $user->id_kel !== $idKel, 403, 'Anda tidak memiliki hak akses untuk kelurahan ini.');
            abort_if(!empty($user->id_kec) && (int) $user->id_kec !== $idKec, 403, 'Anda tidak memiliki hak akses untuk kecamatan ini.');
            return;
        }

        // Kota: terbuka untuk semua wilayah; Kecamatan: terkunci
        $isKota = Access::isSuperUser() || (int) ($user->id_kec ?? 0) === 32;
        abort_if(!$isKota, 403, 'Akun kecamatan tidak dapat mengubah data.');
    }
}