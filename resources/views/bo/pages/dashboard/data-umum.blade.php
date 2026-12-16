<!--begin::Table Container-->
<div class="table-responsive">
    <table class="table table-bordered table-striped align-middle gs-0 gy-4 text-center">
        <!--begin:mana:Table head-->
        <thead>
            <tr class="fw-bold fs-7 text-uppercase bg-light align-middle text-center">
                <th rowspan="3" class="w-50px bg-dark text-white">NO</th>
                <th rowspan="3" class="min-w-150px bg-secondary text-dark">
                    @if (($level ?? 'kecamatan') === 'kelurahan')
                        Nama Kelurahan
                    @else
                        Nama Kecamatan
                    @endif
                </th>
                <th colspan="2" class="bg-danger text-white">Jumlah TP. PKK</th>
                <th rowspan="3" class="w-60px bg-secondary text-dark">RW</th>
                <th colspan="4" class="bg-primary text-white">Jumlah Kelompok</th>
                <th colspan="2" class="bg-success text-white">Jumlah</th>
                <th colspan="2" class="bg-info text-white">Jumlah Jiwa</th>
                <th colspan="6" class="bg-warning text-white">Jumlah Kader</th>
                <th colspan="4" class="bg-pink text-white">Jumlah Tenaga Sekretariat</th>
                <th rowspan="3" class="w-100px bg-secondary text-dark">Keterangan</th>
            </tr>
            <tr class="fw-bold fs-7 text-uppercase align-middle text-center">
                <th rowspan="2" class="bg-light-danger">Desa</th>
                <th rowspan="2" class="bg-light-danger">Kelurahan</th>
                <th rowspan="2" class="bg-light-primary">Dusun / Lingkungan</th>
                <th rowspan="2" class="bg-light-primary">PKK RW</th>
                <th rowspan="2" class="bg-light-primary">PKK RT</th>
                <th rowspan="2" class="bg-light-primary">Dasa Wisma</th>
                <th rowspan="2" class="bg-light-success">KRT</th>
                <th rowspan="2" class="bg-light-success">KK</th>
                <th rowspan="2" class="bg-light-info">L</th>
                <th rowspan="2" class="bg-light-info">P</th>
                <th colspan="2" class="bg-light-warning">Anggota TP PKK</th>
                <th colspan="2" class="bg-light-warning">Umum</th>
                <th colspan="2" class="bg-light-warning">Khusus</th>
                <th colspan="2" class="bg-light-pink">Honorer</th>
                <th colspan="2" class="bg-light-pink">Bantuan</th>
            </tr>
            <tr class="fw-bold fs-7 text-uppercase text-center">
                <th class="bg-light-warning">L</th>
                <th class="bg-light-warning">P</th>
                <th class="bg-light-warning">L</th>
                <th class="bg-light-warning">P</th>
                <th class="bg-light-warning">L</th>
                <th class="bg-light-warning">P</th>
                <th class="bg-light-pink">L</th>
                <th class="bg-light-pink">P</th>
                <th class="bg-light-pink">L</th>
                <th class="bg-light-pink">P</th>
            </tr>
            <tr class="fw-semibold fs-7 text-gray bg-light text-center">
                <td>1</td>
                <td>2</td>
                <td>3</td>
                <td>4</td>
                <td>5</td>
                <td>6</td>
                <td>7</td>
                <td>8</td>
                <td>9</td>
                <td>10</td>
                <td>11</td>
                <td>12</td>
                <td>13</td>
                <td>14</td>
                <td>15</td>
                <td>16</td>
                <td>17</td>
                <td>18</td>
                <td>19</td>
                <td>20</td>
                <td>21</td>
                <td>22</td>
                <td>23</td>
                <td>24</td>
            </tr>
        </thead>
        <!--end::Table head-->
        <!--begin::Table body-->
        <tbody>
            @foreach ($baris as $i => $b)
                @php
                    $lv   = $level ?? 'kecamatan';
                    $id   = $lv === 'kelurahan' ? $b->id_kel : $b->id_kec;
                    $nama = $lv === 'kelurahan' ? $b->nama_kel : $b->nama_kec;
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td class="text-start fw-bold text-uppercase">
                        @if ($lv === 'kecamatan')
                            <a href="{{ route('data-umum.kelurahan', $b->id_kec) }}" class="text-primary">{{ $nama }}</a>
                        @else
                            {{ $nama }}
                        @endif
                    </td>

                    @foreach ($kolom as $k)
                        @php
                            $warnaAngka = match ((int) ($k->jenis_form ?? -1)) {
                                1       => 'text-dark',
                                2       => 'text-primary',
                                default => 'text-gray-800',
                            };
                        @endphp
                        <td @class(['agregat-trigger fw-bold' => !$k->is_disable, $warnaAngka])
                            @unless ($k->is_disable)
                                data-id="{{ $k->id }}"
                                data-kec-id="{{ $lv === 'kelurahan' ? $kec->id_kec : $b->id_kec }}"
                                data-kec-nama="{{ $nama }}"
                                data-kel-id="{{ $lv === 'kelurahan' ? $b->id_kel : 0 }}"
                            @endunless>
                            {{ number_format($data[$id]->{$k->alias} ?? 0, 0, ',', '.') }}
                        </td>
                    @endforeach

                    <td>{{ $data[$id]->keterangan ?? 0 }}</td>
                </tr>
            @endforeach

            @php
                $lvTpKota   = $level ?? 'kecamatan';
                $userTpKota = auth()->user();
                $isKotaRole = $userTpKota && (
                    (int) ($userTpKota->id_kec ?? 0) === 32
                    || (method_exists($userTpKota, 'hasRole') && $userTpKota->hasRole(['kota', 'superadmin', 'admin']))
                    || in_array(strtolower((string) ($userTpKota->role ?? $userTpKota->level ?? '')), ['kota', 'superadmin', 'super_admin', 'admin'], true)
                );
                $isKecOnly  = $userTpKota && !$isKotaRole && !empty($userTpKota->id_kec) && (int) $userTpKota->id_kec !== 32;
            @endphp

            @if ($lvTpKota === 'kecamatan' && !$isKecOnly)
                @php
                    $tpKotaDb = \Illuminate\Support\Facades\DB::table('data_umum_2026')
                        ->where('id_kec', 32)
                        ->whereNull('id_kel')
                        ->where('periode', 2026)
                        ->first();

                    $tpKotaRow = $data['tp_pkk_kota'] ?? ($tpKotaDb ?? (object) []);

                    $kaderKota = \Illuminate\Support\Facades\DB::table('d_kader_2026')
                        ->select('jenis_kader', 'jenis_kelamin', \Illuminate\Support\Facades\DB::raw('COUNT(*) as total'))
                        ->where('id_kec', 32)
                        ->whereNull('id_kel')
                        ->where('periode', 2026)
                        ->whereNull('deleted_at')
                        ->groupBy('jenis_kader', 'jenis_kelamin')
                        ->get();

                    foreach ($kaderKota as $kk) {
                        $jk = strtolower((string) $kk->jenis_kelamin);
                        if ($kk->jenis_kader === 'anggota_tp_pkk') {
                            if ($jk === 'l') $tpKotaRow->anggota_tp_pkk_l = (int) $kk->total;
                            if ($jk === 'p') $tpKotaRow->anggota_tp_pkk_p = (int) $kk->total;
                        } elseif ($kk->jenis_kader === 'umum') {
                            if ($jk === 'l') $tpKotaRow->umum_l = (int) $kk->total;
                            if ($jk === 'p') $tpKotaRow->umum_p = (int) $kk->total;
                        }
                    }

                    $kolomAktifTpKota = [
                        'anggota_tp_pkk_l', 'anggota_tp_pkk_p',
                        'umum_l', 'umum_p',
                        'honorer_l', 'honorer_p',
                        'bantuan_l', 'bantuan_p',
                    ];
                @endphp
                <tr class="fw-bold baris-tp-kota">
                    <td></td>
                    <td class="text-start fw-bold text-uppercase">TP PKK KOTA</td>

                    @foreach ($kolom as $idx => $k)
                        @php
                            $noKolom  = $idx + 3;
                            $bolehIsi = in_array($noKolom, [14, 15, 16, 17, 20, 21, 22, 23], true)
                                || in_array($k->alias, $kolomAktifTpKota, true);
                            $warnaAngka = match ((int) ($k->jenis_form ?? -1)) {
                                1       => 'text-dark',
                                2       => 'text-primary',
                                default => 'text-muted',
                            };
                        @endphp

                        @if ($bolehIsi)
                            <td class="agregat-trigger fw-bold {{ $warnaAngka }}"
                                data-id="{{ $k->id }}"
                                data-kec-id="32"
                                data-kec-nama="TP PKK KOTA"
                                data-nama="TP PKK KOTA"
                                data-kel-id="0"
                                data-is-tp="1">
                                {{ number_format($tpKotaRow->{$k->alias} ?? 0, 0, ',', '.') }}
                            </td>
                        @else
                            <td class="bg-light"></td>
                        @endif
                    @endforeach

                    <td>{{ $tpKotaRow->keterangan ?? '' }}</td>
                </tr>
            @endif

            {{-- BARIS TAMBAHAN: TP PKK KECAMATAN --}}
            @if (($level ?? 'kecamatan') === 'kelurahan' && !empty($data['tp_pkk']))
                @php
                    $tpRow        = $data['tp_pkk'];
                    $kolomAktifTp = [
                        'anggota_tp_pkk_l', 'anggota_tp_pkk_p',
                        'umum_l', 'umum_p',
                        'honorer_l', 'honorer_p',
                        'bantuan_l', 'bantuan_p',
                    ];
                @endphp
                <tr class="fw-bold baris-tp-kec">
                    <td></td>
                    <td class="text-start fw-bold text-uppercase">TP PKK KECAMATAN</td>

                    @foreach ($kolom as $idx => $k)
                        @php
                            $noKolom  = $idx + 3;
                            $bolehIsi = in_array($noKolom, [14, 15, 16, 17, 20, 21, 22, 23], true)
                                || in_array($k->alias, $kolomAktifTp, true);
                            $warnaAngka = match ((int) ($k->jenis_form ?? -1)) {
                                1       => 'text-dark',
                                2       => 'text-primary',
                                default => 'text-muted',
                            };
                        @endphp

                        @if ($bolehIsi)
                            <td class="agregat-trigger fw-bold {{ $warnaAngka }}"
                                data-id="{{ $k->id }}"
                                data-kec-id="{{ $kec->id_kec }}"
                                data-kec-nama="TP PKK KECAMATAN"
                                data-nama="TP PKK KECAMATAN"
                                data-kel-id="0"
                                data-is-tp="1">
                                {{ number_format($tpRow->{$k->alias} ?? 0, 0, ',', '.') }}
                            </td>
                        @else
                            <td class="bg-light"></td>
                        @endif
                    @endforeach

                    <td>{{ $tpRow->keterangan ?? '' }}</td>
                </tr>
            @endif
        </tbody>
        <!--end::Table body-->
        <!--begin::Table foot (Total)-->
        <tfoot>
            <tr class="fw-bold fs-6 bg-light-success text-dark">
                <td colspan="2" class="text-center">JUMLAH SELURUHNYA</td>
                @foreach ($kolom as $k)
                    <td>{{ number_format($data->sum($k->alias), 0, ',', '.') }}</td>
                @endforeach
                <td></td>
            </tr>
        </tfoot>
        <!--end::Table foot-->
    </table>
</div>
<!--end::Table Container-->
<!--begin::Petunjuk Pengisian-->
<div class="konten-panduan-tab d-none">
    <div class="text-center">
        <img src="{{ asset(($level ?? 'kecamatan') === 'kelurahan'
                    ? 'img/new_d_data_umum/3dataumum_kelurahan.jpg'
                    : 'img/new_d_data_umum/2dataumum_kecamatan.jpg') }}"
             alt="Petunjuk Pengisian Data Umum PKK"
             class="img-fluid border rounded"
             style="width: 100%; max-width: 1300px;">
    </div>
</div>
<!--end::Petunjuk Pengisian-->