@extends('bo.layout.app')

@push('css')
    <style>
        .table td, .table th {
            padding: 16px 16px !important;
        }
        .table th:first-child,
        .table td:first-child {
            min-width: 60px;
        }
        .table th:nth-child(3),
        .table td:nth-child(3) {
            min-width: 70px;
        }
        .table tbody td {
            text-align: center !important;
        }
        .table thead th > :not(caption) > * > * {
            border-left: 0.5px solid #dee2e6;
            border-right: 0.5px solid #dee2e6;
        }
        .bg-pink {
            background-color: #d63384 !important;
        }
        .bg-light-pink {
            background-color: #fce4f0 !important;
        }
        .agregat-trigger {
            cursor: pointer !important;
        }
        .agregat-trigger:hover {
            opacity: 0.8;
        }
        tr.text-gray td {
            color: var(--bs-gray-600) !important;
        }

        table[id^="kt_table_"] th,
        table[id^="kt_table_"] td {
            text-align: center !important;
            vertical-align: middle !important;
        }

        .dataTables_wrapper table[id^="kt_table_"] th,
        .dataTables_wrapper table[id^="kt_table_"] td {
            text-align: center !important;
        }

        .nav-tabs .nav-link.active,
        .nav-tabs .nav-link:hover,
        .nav-tabs .nav-link.text-active-primary.active,
        .nav-tabs .nav-link.text-active-primary:hover,
        .nav-line-tabs .nav-item .nav-link.active,
        .nav-line-tabs .nav-item .nav-link:hover:not(.disabled) {
            color: #3FAAB2 !important;
        }

        .nav-line-tabs .nav-item .nav-link.active,
        .nav-line-tabs .nav-item .nav-link:hover:not(.disabled) {
            border-bottom-color: #3FAAB2 !important;
        }

        .nav-line-tabs .nav-item .nav-link.active::after,
        .nav-line-tabs .nav-item .nav-link:hover:not(.disabled)::after,
        .nav-line-tabs .nav-item.show .nav-link::after {
            background-color: #3FAAB2 !important;
        }
        #modalIsi table th,
        #modalIsi table td {
            text-align: center !important;
            vertical-align: middle !important;
        }
        #modalIsi table thead th {
            background-color: #3b9eff !important;
            color: #fff !important;
            text-transform: uppercase;
            font-size: 0.85rem;
        }
        #modalIsi table tbody td {
            border-left: 0 !important;
            border-right: 0 !important;
        }
        #modalIsi table thead th {
            border-left: 0 !important;
            border-right: 0 !important;
        }
        #modalIsi table tbody tr:nth-child(odd) td {
            background-color: #f1f1f2 !important;
        }
        #modalIsi table tbody tr:nth-child(even) td {
            background-color: #ffffff !important;
        }
        /* Baris TP PKK KECAMATAN & JUMLAH SELURUHNYA di semua tab dashboard */
        tr.baris-tp-kec td {
            background-color: #f1f1f2 !important;
        }
        tr.baris-jumlah-seluruhnya td {
            background-color: #fdebd0 !important;
            font-weight: 600;
        }
    </style>
@endpush

@section('content')

<div class="card mb-5 mb-xl-10">
    <!--begin::Card header-->
    <div class="card-header border-0 pt-5">
        @php
            $tabAktif = $activeTab ?? 'data_umum';
        
            $tabs = [
                'data_umum' => ['Data Umum PKK', 'kt_tab_data_umum', 'bo.pages.dashboard.data-umum'],
                'pokja1'    => ['Pokja I',       'kt_tab_pokja_1',   'bo.pages.dashboard.pokja-1'],
                'pokja2'    => ['Pokja II',      'kt_tab_pokja_2',   'bo.pages.dashboard.pokja-2'],
                'pokja3'    => ['Pokja III',     'kt_tab_pokja_3',   'bo.pages.dashboard.pokja-3'],
                'pokja4'    => ['Pokja IV',      'kt_tab_pokja_4',   'bo.pages.dashboard.pokja-4'],
            ];
        @endphp
        <ul class="nav nav-tabs nav-line-tabs nav-line-tabs-2x border-0 fs-4 fw-semibold mb-5">
            @foreach ($tabs as $kunci => [$label, $idTab, $viewTab])
                <li class="nav-item">
                    <a class="nav-link text-active-primary pb-4 {{ $tabAktif === $kunci ? 'active' : '' }}"
                    data-bs-toggle="tab" href="#{{ $idTab }}">{{ $label }}</a>
                </li>
            @endforeach
        </ul>
    </div>
    <!--end::Card header-->

    <!--begin::Card body-->
    <div class="card-body pt-0">
        <!--begin::Filter Periode-->
        <div class="d-flex justify-content-between align-items-center mb-8">
            <div class="d-flex align-items-center">
                <label class="fs-6 fw-bold text-gray-700 me-3">Periode</label>
                <div class="w-150px">
                    <select class="form-select form-select-solid" data-control="select2" data-hide-search="true">
                        <option value="2026" selected>2026</option>
                        <option value="2025">2025</option>
                        <option value="2024">2024</option>
                    </select>
                </div>
            </div>

            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalPanduanGlobal">
                <i class="bi bi-info-circle-fill me-2"></i> Lihat Panduan
            </button>
        </div>
        <!--end::Filter Periode-->

        @if (($level ?? '') === 'kelurahan' && empty(auth()->user()->id_kec) && empty(auth()->user()->id_kel))
            <div class="mb-5 d-flex align-items-center">
                <a href="{{ route('dashboard') }}"
                class="btn btn-light btn-sm d-inline-flex align-items-center gap-2 rounded-2 px-4 py-2">
                    <i class="bi bi-arrow-left"></i>
                    <span>Kembali</span>
                </a>
            </div>
        @endif

        <!--begin::Tab Content-->
        <div class="tab-content">
            @foreach ($tabs as $kunci => [$label, $idTab, $viewTab])
                <div id="{{ $idTab }}" class="tab-pane fade {{ $tabAktif === $kunci ? 'show active' : '' }}">
                    @include($viewTab)
                </div>
            @endforeach
        </div>
        <!--end::Tab Content-->
    </div>
    <!--end::Card body-->
</div>

<!--begin::Modal - Dinamis-->
<div class="modal fade" id="modalDinamis" tabindex="-1">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="modalJudul"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="modalIsi"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="modalFormDinamis" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header bg-success py-4">
        <h5 class="modal-title text-white fw-bold" id="judulFormDinamis">
          <i class="fas fa-plus-circle text-white me-2"></i>Tambah Data
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body p-6" id="isiFormDinamis"></div>
      <div class="modal-footer border-0 pt-0 px-6 pb-6">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="button" class="btn btn-success" id="btnSimpanFormDinamis">
          <i class="fas fa-save me-1"></i> Simpan
        </button>
      </div>
    </div>
  </div>
</div>

<!--begin::Modal - Panduan Pengisian Data-->
<div class="modal fade" id="modalPanduanGlobal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title fw-bold">Panduan Pengisian Data</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-6" id="modalPanduanBody"></div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
      </div>
    </div>
  </div>
</div>

<!--begin::Modal - Form Pokja 1-->
<div class="modal fade" id="modalFormPokja1" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-primary text-white py-4">
        <h5 class="modal-title text-white fw-bold" id="judulFormPokja1">Tambah Data</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <form id="formDynamicPj1" class="modal-body p-6 row g-3"></form>
      <div class="modal-footer border-0 pt-0 px-6 pb-6">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" form="formDynamicPj1" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan</button>
      </div>
    </div>
  </div>
</div>

@push('js')
  <script src="{{ asset('assets/js/custom/pages/dashboard-pkk/index.js') }}"></script>
<script>


const modal     = new bootstrap.Modal(document.getElementById('modalDinamis'));
const modalForm = new bootstrap.Modal(document.getElementById('modalFormDinamis'));
const CSRF      = '{{ csrf_token() }}';

let ctx = {};
let berubah = false;
let pindahKeForm = false;
let kembaliKeModalUtama = true;

const esc = s => String(s ?? '').replace(/[&<>"']/g,
  c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

function rapikanBarisDashboard() {
  document.querySelectorAll('.tab-content table tbody tr').forEach(tr => {
    const teks = tr.textContent.toUpperCase();

    if (teks.includes('TP PKK KECAMATAN')) {
      tr.classList.add('baris-tp-kec');
      // Kosongkan kolom No (kolom pertama) jika berisi angka urut
      const tdNo = tr.querySelector('td:first-child');
      if (tdNo && /^\d+$/.test(tdNo.textContent.trim())) {
        tdNo.textContent = '';
      }
    }

    if (teks.includes('JUMLAH SELURUHNYA')) {
      tr.classList.add('baris-jumlah-seluruhnya');
    }
  });
}

document.addEventListener('DOMContentLoaded', rapikanBarisDashboard);
// Jalankan ulang saat DataTables selesai render atau saat pindah tab
$(document).on('draw.dt', rapikanBarisDashboard);
document.querySelectorAll('a[data-bs-toggle="tab"]').forEach(tab => {
  tab.addEventListener('shown.bs.tab', rapikanBarisDashboard);
});

function notif(pesan, tipe = 'info') {
  if (typeof Swal === 'undefined') { alert(pesan); return; }
  const judul = { error: 'Terjadi Kesalahan', warning: 'Perhatian', success: 'Berhasil', info: 'Informasi' }[tipe] ?? '';
  Swal.fire({
    icon: tipe,
    title: judul,
    text: pesan,
    confirmButtonText: 'OK',
    customClass: { confirmButton: 'btn btn-primary' },
    buttonsStyling: false,
    didOpen: el => { el.querySelector('.swal2-html-container').style.whiteSpace = 'pre-line'; },
  });
}

async function konfirmasi(pesan, teksYa = 'Ya, hapus') {
  if (typeof Swal === 'undefined') return confirm(pesan);
  const r = await Swal.fire({
    icon: 'warning',
    title: 'Konfirmasi',
    text: pesan,
    showCancelButton: true,
    confirmButtonText: teksYa,
    cancelButtonText: 'Batal',
    reverseButtons: true,
    customClass: { confirmButton: 'btn btn-danger ms-2', cancelButton: 'btn btn-light' },
    buttonsStyling: false,
  });
  return r.isConfirmed;
}

document.getElementById('modalDinamis').addEventListener('hidden.bs.modal', () => {
  if (pindahKeForm) { pindahKeForm = false; return; }
  if (berubah) { berubah = false; location.reload(); }
});

document.getElementById('modalFormDinamis').addEventListener('show.bs.modal', () => {
  pindahKeForm = true;
  modal.hide();
});

document.getElementById('modalFormDinamis').addEventListener('hidden.bs.modal', () => {
  if (kembaliKeModalUtama) {
    modal.show();
  }
});

function bukaFormPopup(judul, isEdit, htmlBody, onSimpan) {
  document.getElementById('judulFormDinamis').innerHTML =
    `<i class="fas ${isEdit ? 'fa-edit' : 'fa-plus-circle'} text-white me-2"></i>${esc(judul)}`;
  document.getElementById('isiFormDinamis').innerHTML = htmlBody;

  const btnSimpan = document.getElementById('btnSimpanFormDinamis');
  btnSimpan.disabled = false;
  btnSimpan.onclick = () => {
    btnSimpan.disabled = true;
    Promise.resolve(onSimpan()).finally(() => {
      btnSimpan.disabled = false;
    });
  };

  kembaliKeModalUtama = true;
  modalForm.show();
}

document.addEventListener('click', function (e) {
  const el = e.target.closest('.agregat-trigger[data-id]');
  if (!el) return;
  ctx = {
    id: el.dataset.id,
    kec: el.dataset.kecId,
    kel: el.dataset.kelId ?? 0,
    isTp: el.dataset.isTp ?? 0,
    nama: el.dataset.kecNama
  };
  muat();
});

document.addEventListener('click', function (e) {
  const el = e.target.closest('.pokja1-detail-trigger');
  if (!el) return;

  ctx = {
    isPokja1: true,
    flagKolom: el.dataset.flagKolom,
    tipe: el.dataset.tipe,
    pertanyaanId: el.dataset.pertanyaanId ?? '',
    kec: el.dataset.kecId,
    kel: el.dataset.kelId ?? 0,
    nama: el.dataset.judul ?? ''
  };
  muatPokja1();
});

function muatPokja1() {
  const params = new URLSearchParams({
    flag_kolom: ctx.flagKolom,
    tipe: ctx.tipe,
    kec: ctx.kec,
    kel: ctx.kel,
    pertanyaan_id: ctx.pertanyaanId
  });

  fetch(`{{ route('pokja-1.detail') }}?${params.toString()}`, {
    headers: { 'Accept': 'application/json' }
  })
    .then(async r => {
      const hasil = await r.json();
      if (!r.ok) {
        throw new Error(hasil.message || `HTTP Error ${r.status}`);
      }
      return hasil;
    })
    .then(hasil => {
      document.getElementById('modalJudul').textContent = `DETAIL ${ctx.nama}`;
      tampilkanPokja1(hasil);
    })
    .catch(err => notif('Gagal memuat detail Pokja 1:\n' + err.message, 'error'));
}

function alertAksesKota() {
  if (typeof Swal !== 'undefined') {
    Swal.fire({
      icon: 'info',
      title: 'Akses Dibatasi',
      text: 'Perubahan data hanya bisa dilakukan di akun kecamatan atau kelurahan',
      confirmButtonText: 'Mengerti',
      customClass: { confirmButton: 'btn btn-primary' }
    });
  } else {
    alert('Perubahan data hanya bisa dilakukan di akun kecamatan atau kelurahan');
  }
}

function tampilkanPokja1(hasil) {
  ctx.namaKec = hasil.pokja1_meta?.nama_kec ?? '';
  ctx.namaKel = hasil.pokja1_meta?.nama_kel ?? '';
  const isi = document.getElementById('modalIsi');

  if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tabelModal')) {
    $('#tabelModal').DataTable().destroy();
  }

  const adaAksi = Boolean(hasil.bisa_tambah || hasil.bisa_edit || hasil.bisa_ubah || hasil.is_kota);
  const kolom = hasil.kolom.filter(k => k !== 'id');
  const baris = hasil.rows.map((r, i) => {
    let tombolAksi = '';
    if (adaAksi) {
      if (hasil.is_kota) {
        tombolAksi = ctx.tipe === 'kader'
          ? `<button type="button" class="btn btn-sm" style="background-color:#d5d7e2; color:#4b5675;" onclick="alertAksesKota()"><i class="fas fa-lock"></i></button>`
          : `<button type="button" class="btn btn-sm btn-warning me-1" onclick="alertAksesKota()"><i class="fas fa-edit"></i></button>
             <button type="button" class="btn btn-sm btn-danger" onclick="alertAksesKota()"><i class="fas fa-trash"></i></button>`;
      } else {
        tombolAksi = `<button type="button" class="btn btn-sm btn-warning btn-edit-pj1 me-1" data-idx="${i}"><i class="fas fa-edit"></i></button>
                      <button type="button" class="btn btn-sm btn-danger btn-hapus-pj1" data-id="${esc(r.id)}"><i class="fas fa-trash"></i></button>`;
      }
    }

    return `<tr>
      <td>${i + 1}</td>
      ${kolom.map(k => `<td>${esc(r[k] ?? '-')}</td>`).join('')}
      ${adaAksi ? `<td class="text-nowrap">${tombolAksi}</td>` : ''}
    </tr>`;
  }).join('');

  isi.innerHTML = `
    ${hasil.bisa_tambah ? '<div class="mb-4"><button class="btn btn-sm btn-primary" id="btnTambahPj1">+ Tambah Data</button></div>' : ''}
    <table id="tabelModal" class="table table-bordered table-striped">
      <thead>
        <tr>
          <th>NO</th>
          ${kolom.map(k => `<th>${esc(k.replace(/_/g, ' ').toUpperCase())}</th>`).join('')}
          ${adaAksi ? '<th>AKSI</th>' : ''}
        </tr>
      </thead>
      <tbody>${baris}</tbody>
    </table>`;

  if ($.fn.DataTable) {
    $('#tabelModal').DataTable({
      pageLength: 10,
      language: {
        emptyTable: 'Tidak ada data untuk ditampilkan', lengthMenu: '_MENU_',
        info: 'Showing _START_ to _END_ of _TOTAL_ records', infoEmpty: 'Showing no records',
        search: 'Search:', paginate: { previous: '‹', next: '›' }
      },
      dom:
        "<'row mb-3'<'col-sm-12 col-md-6 d-flex align-items-center justify-content-start'l><'col-sm-12 col-md-6 d-flex align-items-center justify-content-end'f>>" +
        "<'row'<'col-sm-12'tr>>" +
        "<'row mt-3'<'col-sm-12 col-md-5 d-flex align-items-center justify-content-start'i><'col-sm-12 col-md-7 d-flex align-items-center justify-content-end'p>>"
    });
  }

  isi.onclick = async (e) => {
    const ed = e.target.closest('.btn-edit-pj1');
    if (ed) {
      formPokja1(hasil.rows[+ed.dataset.idx]);
      return;
    }
    const del = e.target.closest('.btn-hapus-pj1');
    if (!del) return;
    if (!(await konfirmasi('Hapus data ini?'))) return;

    kirim(`/pokja-1/delete/${del.dataset.id}`, 'DELETE', { tipe: ctx.tipe, flag_kolom: ctx.flagKolom })
      .then(() => { berubah = true; muatPokja1(); })
      .catch(err => notif(err.message, 'error'));
  };

  const btnTambah = document.getElementById('btnTambahPj1');
  if (btnTambah) btnTambah.onclick = () => formPokja1();

  modal.show();
}

const modalFormPj1 = new bootstrap.Modal(document.getElementById('modalFormPokja1'));
let kembaliKeModalPj1 = true;

document.getElementById('modalFormPokja1').addEventListener('show.bs.modal', () => {
  pindahKeForm = true;
  modal.hide();
});

document.getElementById('modalFormPokja1').addEventListener('hidden.bs.modal', () => {
  if (kembaliKeModalPj1) {
    modal.show();
  }
});

function formPokja1(data = null) {
  const isKader = ctx.tipe === 'kader';
  const isVol   = ctx.tipe === 'volume';
  const isTpKec = String(ctx.kel) === 'tp_pkk';
  const kegiatan = ({ kisah: 'Kemangi', krisan: 'Krisan', kilas: 'Kilas', kiat: 'Kiat', kisak: 'Kisak', pkbn: 'PKBN' })[ctx.flagKolom] || ctx.flagKolom.toUpperCase();

  const labelJudul = isKader
    ? `${data ? 'Edit' : 'Tambah'} Data Kader Pokja I`
    : (isVol ? `${data ? 'Edit' : 'Tambah'} Data Lotus` : `${data ? 'Edit' : 'Tambah'} Peserta Lotus`);
  const ikonJudul = isKader || isVol
    ? (data ? 'fa-edit' : 'fa-plus-circle')
    : (data ? 'fa-user-edit' : 'fa-user-plus');

  document.getElementById('judulFormPokja1').innerHTML =
    `<i class="fas ${ikonJudul} text-white me-2"></i>${labelJudul}`;

  const opsiUtama = ['Ibu', 'Ayah', 'Wali', 'Suami', 'Istri'];
  const rawHub = data ? (data.hubungan_keluarga || data.pendamping || 'Ibu') : 'Ibu';
  const matchUtama = opsiUtama.find(o => o.toUpperCase() === String(rawHub).toUpperCase());
  const pendampingAwal = matchUtama || (data ? 'Lainnya' : 'Ibu');
  const isLainnyaAwal = pendampingAwal === 'Lainnya';

  const labelNikAwal  = isLainnyaAwal ? 'NIK Pendamping' : `NIK ${pendampingAwal}`;
  const labelNamaAwal = isLainnyaAwal ? 'Nama Pendamping' : `Nama ${pendampingAwal}`;
  const phNikAwal     = isLainnyaAwal ? 'Ketik NIK pendamping' : `NIK ${pendampingAwal.toLowerCase()}`;
  const phNamaAwal    = isLainnyaAwal ? 'Ketik nama pendamping' : `Nama ${pendampingAwal.toLowerCase()}`;

  const fields = isKader ? [
    ['nik', 'NIK', 6, 'text', true, { maxlength: 16, valKey: 'nik_asli', placeholder: '16 digit NIK' }],
    ['no_kk', 'No KK', 6, 'text', false, { maxlength: 16, valKey: 'no_kk_asli', placeholder: '16 digit No KK' }],
    ['nama', 'Nama Kader', 12, 'text', true, { placeholder: 'Masukkan nama lengkap' }],
    ['jenis_kelamin', 'Jenis Kelamin', 6, 'select', true, { options: ['L', 'P'], valKey: 'kelamin' }],
    ['jabatan', 'Jabatan', 6, 'select', true, { options: ['Ketua POKJA I', 'Sekretaris POKJA I', 'Anggota POKJA I'] }],
    ['no_hp', 'No HP', 6, 'text', false, { placeholder: 'Contoh: 08123456789' }],
    ['rw', 'RW', 3, 'text', false, { maxlength: 5, placeholder: '01' }],
    ['rt', 'RT', 3, 'text', false, { maxlength: 5, placeholder: '01' }],
    ['alamat', 'Alamat', 12, 'textarea', false, { rows: 2, placeholder: 'Masukkan alamat lengkap' }],
    ['nama_kec', 'Kecamatan', 6, 'text', false, { valKey: 'kecamatan', value: ctx.namaKec, disabled: true }],
    ['nama_kel', 'Kelurahan', 6, 'text', false, { valKey: 'kelurahan', value: ctx.namaKel, disabled: true }],
  ] : (isVol ? (isTpKec ? [
    ['nama', `Nama ${kegiatan}`, 12, 'text', true, { placeholder: 'Masukkan nama' }],
    ['alamat', `Alamat ${kegiatan}`, 12, 'textarea', true, { placeholder: 'Masukkan alamat', rows: 3 }],
    ['nama_kec', 'Kecamatan', 6, 'text', false, { valKey: 'kecamatan', value: ctx.namaKec, disabled: true }],
    ['nama_kel', 'Kelurahan', 6, 'text', false, { valKey: 'kelurahan', value: '- Tidak ada kelurahan -', disabled: true }],
    ['rw', 'RW', 6, 'text', true, { placeholder: 'Contoh: 01', maxlength: 5 }],
    ['', '', 6, 'spacer', false, {}],
    ['tahun', 'Tahun', 12, 'select', true, { options: ['2025', '2026'], placeholder: '-- PILIH TAHUN --' }],
  ] : [
    ['nama', `Nama ${kegiatan}`, 12, 'text', true, { placeholder: 'Masukkan nama' }],
    ['alamat', `Alamat ${kegiatan}`, 12, 'textarea', true, { placeholder: 'Masukkan alamat', rows: 3 }],
    ['nama_kec', 'Kecamatan', 6, 'text', false, { valKey: 'kecamatan', value: ctx.namaKec, disabled: true }],
    ['nama_kel', 'Kelurahan', 6, 'text', false, { valKey: 'kelurahan', value: ctx.namaKel, disabled: true }],
    ['rw', 'RW', 6, 'text', true, { placeholder: 'Contoh: 01', maxlength: 5 }],
    ['', '', 6, 'spacer', false, {}],
    ['tahun', 'Tahun', 6, 'select', true, { options: ['2025', '2026'], value: '2026' }],
    ['tahap', 'Tahap', 6, 'select', true, { options: ['Tahap 1', 'Tahap 2', 'Tahap 3', 'Tahap 4'] }],
  ]) : [
    ['nik', 'NIK', 12, 'nik_search', true, { maxlength: 16, valKey: 'nik_asli', placeholder: 'Masukkan NIK', help: 'Masukkan NIK kemudian klik Cari NIK.' }],
    ['no_kk', 'No KK', 12, 'text', true, { maxlength: 16, valKey: 'no_kk_asli', placeholder: 'Masukkan No KK' }],
    ['nama', 'Nama', 12, 'text', true, { placeholder: 'Masukkan nama' }],
    ['jenis_pendamping', 'Pendamping', 12, 'select', true, { options: ['Ibu', 'Ayah', 'Wali', 'Suami', 'Istri', 'Lainnya'], value: pendampingAwal, noEmptyOption: true }],
    ['nik_pendamping', labelNikAwal, 6, 'text', false, { maxlength: 16, valKey: 'nik_pendamping_asli', placeholder: phNikAwal, labelId: 'lblNikPendamping' }],
    ['pendamping', labelNamaAwal, 6, 'text', false, { valKey: 'nama_pendamping', placeholder: phNamaAwal, labelId: 'lblNamaPendamping' }],
    ['hubungan_keluarga', 'Hubungan Keluarga', 12, 'text', isLainnyaAwal, { placeholder: 'Contoh: NENEK, PAMAN, KAKAK', value: isLainnyaAwal ? rawHub : '', wrapId: 'wrapHubunganKeluarga', hidden: !isLainnyaAwal }],
    ['alamat', 'Alamat', 12, 'textarea', false, { rows: 3, placeholder: 'Masukkan alamat' }],
    ['rw', 'RW', 6, 'text', false, { maxlength: 5, placeholder: 'Contoh: 01' }],
    ['rt', 'RT', 6, 'text', false, { maxlength: 5, placeholder: 'Contoh: 01' }],
    ['tahun', 'Tahun', 12, 'select', true, { options: ['2025', '2026'], placeholder: '-- PILIH TAHUN --' }],
  ]);

  const form = document.getElementById('formDynamicPj1');
  form.innerHTML = fields.map(([name, label, col, type, req, opt = {}]) => {
    if (type === 'spacer') return `<div class="col-${col}"></div>`;

    const rawVal = (data && name !== 'jenis_pendamping' && name !== 'hubungan_keluarga') ? data[opt.valKey || name] : null;
    const val = (rawVal !== null && rawVal !== undefined && rawVal !== '') ? rawVal : (opt.value ?? '');
    const attr = `name="${name}" ${req ? 'required' : ''} ${opt.disabled ? 'disabled' : ''} ${opt.maxlength ? `maxlength="${opt.maxlength}"` : ''} placeholder="${opt.placeholder || ''}"`;

    if (type === 'nik_search') {
      return `
        <div class="col-${col}">
          <label class="form-label fw-semibold">${label}${req ? ' <span class="text-danger">*</span>' : ''}</label>
          <div class="input-group">
            <input id="pj1NikInput" class="form-control form-control-solid" value="${esc(val)}" ${attr}>
            <button type="button" class="btn btn-primary" id="btnCariNikPj1">
              <i class="fas fa-search me-1"></i> Cari NIK
            </button>
          </div>
          ${opt.help ? `<div class="form-text text-muted">${esc(opt.help)}</div>` : ''}
        </div>`;
    }

    let input = `<input class="form-control form-control-solid ${opt.disabled ? 'bg-light' : ''}" value="${esc(val)}" ${attr}>`;
    if (type === 'textarea') input = `<textarea class="form-control form-control-solid" rows="${opt.rows || 2}" ${attr}>${esc(val)}</textarea>`;
    if (type === 'select') {
      const emptyOpt = opt.noEmptyOption ? '' : `<option value="">${opt.placeholder || '-- PILIH --'}</option>`;
      input = `<select class="form-select form-select-solid" ${attr}>${emptyOpt}` +
        opt.options.map(o => `<option value="${o}" ${String(val).toUpperCase() === String(o).toUpperCase() ? 'selected' : ''}>${o}</option>`).join('') + `</select>`;
    }
    return `<div ${opt.wrapId ? `id="${opt.wrapId}"` : ''} class="col-${col} ${opt.hidden ? 'd-none' : ''}"><label ${opt.labelId ? `id="${opt.labelId}"` : ''} class="form-label fw-semibold">${label}${req ? ' <span class="text-danger">*</span>' : ''}</label>${input}</div>`;
  }).join('');

  // Toggle label NIK/Nama Pendamping & tampilkan Hubungan Keluarga saat pilih "Lainnya"
  const selPendamping = form.querySelector('[name="jenis_pendamping"]');
  if (selPendamping) {
    selPendamping.addEventListener('change', () => {
      const p = selPendamping.value;
      const isLainnya = p === 'Lainnya';
      const lblNik = document.getElementById('lblNikPendamping');
      const lblNama = document.getElementById('lblNamaPendamping');
      const inpNik = form.querySelector('[name="nik_pendamping"]');
      const inpNama = form.querySelector('[name="pendamping"]');
      const wrapHub = document.getElementById('wrapHubunganKeluarga');
      const inpHub = form.querySelector('[name="hubungan_keluarga"]');

      if (lblNik) lblNik.textContent = isLainnya ? 'NIK Pendamping' : `NIK ${p}`;
      if (lblNama) lblNama.textContent = isLainnya ? 'Nama Pendamping' : `Nama ${p}`;
      if (inpNik) inpNik.placeholder = isLainnya ? 'Ketik NIK pendamping' : `NIK ${p.toLowerCase()}`;
      if (inpNama) inpNama.placeholder = isLainnya ? 'Ketik nama pendamping' : `Nama ${p.toLowerCase()}`;

      if (wrapHub && inpHub) {
        if (isLainnya) {
          wrapHub.classList.remove('d-none');
          inpHub.required = true;
        } else {
          wrapHub.classList.add('d-none');
          inpHub.required = false;
          inpHub.value = '';
        }
      }
    });
  }

  // Tombol Cari NIK pada form Peserta Lotus
  const btnCariNikPj1 = document.getElementById('btnCariNikPj1');
  if (btnCariNikPj1) {
    btnCariNikPj1.onclick = () => {
      const nik = document.getElementById('pj1NikInput').value.trim();
      if (!nik) return notif('Masukkan NIK terlebih dahulu.', 'warning');
      fetch(`/pokja-3/cari-nik?nik=${encodeURIComponent(nik)}`, { headers: { 'Accept': 'application/json' } })
        .then(async r => ({ ok: r.ok, j: await r.json() }))
        .then(({ ok, j }) => {
          if (!ok) return notif(j.message || 'NIK tidak ditemukan, silakan lengkapi manual.', 'warning');
          const d = j.data;
          const setVal = (fieldName, value) => {
            const el = form.querySelector(`[name="${fieldName}"]`);
            if (el) el.value = value ?? '';
          };
          setVal('no_kk', d.no_kk);
          setVal('nama', d.nama);
          setVal('alamat', d.alamat);
          setVal('rw', d.rw);
          setVal('rt', d.rt);
        })
        .catch(() => notif('Gagal mencari data NIK.', 'error'));
    };
  }

  kembaliKeModalPj1 = true;

  form.onsubmit = (e) => {
    e.preventDefault();
    const rawData = Object.fromEntries(new FormData(form));
    if (rawData.jenis_pendamping) {
      rawData.hubungan_keluarga = rawData.jenis_pendamping === 'Lainnya'
        ? (rawData.hubungan_keluarga || '').trim()
        : rawData.jenis_pendamping;
    }

    const payload = Object.assign(rawData, {
      flag_kolom: ctx.flagKolom, tipe: ctx.tipe, pertanyaan_id: ctx.pertanyaanId, id_kec: ctx.kec, id_kel: ctx.kel
    });

    (data ? kirim(`/pokja-1/update/${data.id}`, 'PUT', payload) : kirim('/pokja-1/store', 'POST', payload))
      .then(() => {
        berubah = true;
        kembaliKeModalPj1 = false;
        modalFormPj1.hide();
        muatPokja1();
      })
      .catch(err => notif(err.message, 'error'));
  };

  modalFormPj1.show();
}

function muat() {
  fetch(`/modal/${ctx.id}?kec=${ctx.kec}&kel=${ctx.kel}&is_tp=${ctx.isTp ?? 0}`, { headers: { 'Accept': 'application/json' } })
    .then(async r => {
      const j = await r.json().catch(() => ({}));
      if (!r.ok) throw new Error(j.message || `Error ${r.status}`);
      return j;
    })
    .then(tampilkan)
    .catch(err => notif(err.message, 'error'));
}

function kirim(url, method, body) {
  return fetch(url, {
    method,
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
    body: body ? JSON.stringify(body) : undefined,
  }).then(async r => {
    const j = await r.json().catch(() => ({}));
    if (!r.ok) {
      const pesan = j.errors
        ? Object.values(j.errors).flat().join('\n')
        : (j.message || `Gagal memproses permintaan (${r.status})`);
      throw new Error(pesan);
    }
    return j;
  });
}

function tampilkan(hasil) {
  ctx.judulIndikator = hasil.judul.replace(/_/g, ' ');
  document.getElementById('modalJudul').textContent =
    `DETAIL ${ctx.judulIndikator} - ${ctx.nama ?? ''}`;
  const isi = document.getElementById('modalIsi');

  if ($.fn.DataTable && $.fn.DataTable.isDataTable('#tabelModal')) {
    $('#tabelModal').DataTable().destroy();
  }

  if (hasil.tampilan === 'angka') {
    const nilai = hasil.rows[0]?.nilai ?? 0;
    if (+ctx.kel > 0 && hasil.bisa_input) {
      isi.innerHTML = `
        <div class="input-group">
          <input type="number" min="0" step="1" id="inputAgregat" class="form-control" value="${esc(nilai)}">
          <button class="btn btn-primary" id="btnSimpanAgregat">Simpan</button>
        </div>`;
      document.getElementById('btnSimpanAgregat').onclick = () => {
        kirim(hasil.url_agregat || '/pokja-3/agregat', 'POST', {
          id_pertanyaan: ctx.id, id_kec: +ctx.kec, id_kel: +ctx.kel,
          nilai: document.getElementById('inputAgregat').value,
        }).then(() => { berubah = true; modal.hide(); })
          .catch(err => notif(err.message, 'error'));
      };
    } else {
      isi.innerHTML = `<input class="form-control" value="${esc(nilai)}" readonly>`;
    }
  } else {
    const isDataUmum = hasil.tb_dashboard === 'data_umum_2026';
    const isGkstb    = ['kesehatan', 'kelestarian_lh', 'perencanaan_sehat'].includes(hasil.alias);
    const isPokja4   = !isGkstb && (hasil.tb_dashboard === 'd_pokja_4_2026' || ['imunisasi', 'pkg', 'tbc'].includes(hasil.alias));
    const isKfPokja2 = hasil.tb_dashboard === 'd_pokja_2_2026' && ['kf_klp', 'kf_warga'].includes(hasil.alias);

    const parseKategori = raw => {
      try {
        const arr = typeof raw === 'string' ? JSON.parse(raw) : raw;
        return Array.isArray(arr) ? arr : [String(raw ?? '-')];
      } catch {
        return [String(raw ?? '-')];
      }
    };

    const adaAksi = hasil.bisa_ubah || hasil.bisa_edit;
    const kolom = hasil.kolom.filter(k => k !== 'id');
    const baris = hasil.rows.map((r, i) =>
      `<tr><td>${i + 1}</td>${kolom.map(k => {
        if (isGkstb && k === 'KATEGORI') {
          const items = parseKategori(r[k]).map(item => `<li>${esc(item)}</li>`).join('');
          return `<td class="text-start"><ul class="mb-0 ps-4">${items}</ul></td>`;
        }
        return `<td>${esc(r[k])}</td>`;
      }).join('')}
        ${adaAksi ? `<td class="text-nowrap">
          ${hasil.bisa_edit ? `<button class="btn btn-sm btn-warning btn-edit me-1" data-idx="${i}"><i class="fas fa-edit"></i></button>` : ''}
          ${hasil.bisa_ubah ? `<button class="btn btn-sm btn-danger btn-hapus" data-kader="${esc(r.id)}"><i class="fas fa-trash"></i></button>` : ''}
        </td>` : ''}
      </tr>`).join('');

    isi.innerHTML = `
      ${hasil.bisa_tambah ? '<div class="mb-4"><button class="btn btn-sm btn-primary" id="btnTambah">+ Tambah Data</button></div>' : ''}
      <table id="tabelModal" class="table table-bordered table-striped">
        <thead><tr><th>NO</th>${kolom.map(k => `<th>${esc(k.replace(/_/g, ' ').toUpperCase())}</th>`).join('')}${adaAksi ? '<th>AKSI</th>' : ''}</tr></thead>
        <tbody>${baris}</tbody>
      </table>`;

    if ($.fn.DataTable) {
      $('#tabelModal').DataTable({
        pageLength: 10,
        language: {
          emptyTable: 'Tidak ada data untuk ditampilkan', lengthMenu: '_MENU_',
          info: 'Showing _START_ to _END_ of _TOTAL_ records', infoEmpty: 'Showing no records',
          search: 'Search:', paginate: { previous: '‹', next: '›' }
        },
        dom:
          "<'row mb-3'<'col-sm-12 col-md-6 d-flex align-items-center justify-content-start'l><'col-sm-12 col-md-6 d-flex align-items-center justify-content-end'f>>" +
          "<'row'<'col-sm-12'tr>>" +
          "<'row mt-3'<'col-sm-12 col-md-5 d-flex align-items-center justify-content-start'i><'col-sm-12 col-md-7 d-flex align-items-center justify-content-end'p>>"
      });
    }

    isi.onclick = async (e) => {
      const ed = e.target.closest('.btn-edit');
      if (ed) {
        const row = hasil.rows[+ed.dataset.idx];
        if (isGkstb) formGkstb(hasil.alias, row);
        else if (isPokja4) formDetailPokja4(row);
        else if (isKfPokja2) formKfPokja2(hasil.alias, row);
        else formTambahKader(row, hasil);
        return;
      }
      const b = e.target.closest('.btn-hapus');
      if (!b) return;
      if (!(await konfirmasi('Hapus data ini?'))) return;

      const urlHapus = isDataUmum
        ? `/data-umum/detail/${b.dataset.kader}`
        : (isGkstb
            ? `/pokja-4/gkstb/${b.dataset.kader}`
            : (isPokja4
                ? `/pokja-4/detail/${b.dataset.kader}`
                : (isKfPokja2 ? `/pokja-2/kf/${b.dataset.kader}` : `/pokja-3/kader/${b.dataset.kader}`)));

      kirim(urlHapus, 'DELETE', isKfPokja2 ? { alias: hasil.alias } : undefined)
        .then(() => { berubah = true; muat(); })
        .catch(err => notif(err.message, 'error'));
    };

    const btnTambah = document.getElementById('btnTambah');
    if (btnTambah) {
      btnTambah.onclick = () => {
        if (isGkstb) formGkstb(hasil.alias);
        else if (isPokja4) formDetailPokja4();
        else if (isKfPokja2) formKfPokja2(hasil.alias);
        else formTambahKader(null, hasil);
      };
    }
  }
  modal.show();
}

function formKfPokja2(alias, data = null) {
  const isKelompok = alias === 'kf_klp';
  const labelNama  = isKelompok ? 'Nama Kelompok' : 'Nama Kelompok';
  const judulPopup = `${data ? 'Edit' : 'Tambah'} ${isKelompok ? 'Kelompok Belajar' : 'Warga Belajar KF'}`;

  const html = `
    <div class="row g-4">
      <div class="col-12">
        <label class="form-label fw-semibold">${labelNama} <span class="text-danger">*</span></label>
        <input id="kfNama" class="form-control form-control-solid" placeholder="Masukkan ${labelNama.toLowerCase()}" value="${esc(data ? (data['Nama'] ?? data.nama ?? '') : '')}">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Alamat</label>
        <textarea id="kfAlamat" class="form-control form-control-solid" rows="3" placeholder="Masukkan alamat">${esc(data ? (data['Alamat'] ?? data.alamat ?? '') : '')}</textarea>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">RT</label>
        <input id="kfRt" class="form-control form-control-solid" maxlength="10" placeholder="001" value="${esc(data ? (data['Rt'] ?? data.rt ?? '') : '')}">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">RW</label>
        <input id="kfRw" class="form-control form-control-solid" maxlength="10" placeholder="001" value="${esc(data ? (data['Rw'] ?? data.rw ?? '') : '')}">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Jenis Keterampilan</label>
        <input id="kfKeterampilan" class="form-control form-control-solid" placeholder="Contoh: Menjahit, Tata Boga, dll." value="${esc(data ? (data['Jenis Keterampilan'] ?? data.jenis_keterampilan ?? '') : '')}">
      </div>
    </div>`;

  bukaFormPopup(judulPopup, !!data, html, () => {
    const payload = {
      alias,
      nama: document.getElementById('kfNama').value.trim(),
      alamat: document.getElementById('kfAlamat').value.trim(),
      rt: document.getElementById('kfRt').value.trim(),
      rw: document.getElementById('kfRw').value.trim(),
      jenis_keterampilan: document.getElementById('kfKeterampilan').value.trim(),
    };

    const req = data
      ? kirim(`/pokja-2/kf/${data.id}`, 'PUT', payload)
      : kirim('/pokja-2/kf', 'POST', {
          id_pertanyaan: ctx.id,
          id_kec: +ctx.kec,
          id_kel: +ctx.kel,
          ...payload,
        });

    return req.then(() => {
      berubah = true;
      kembaliKeModalUtama = false;
      modalForm.hide();
      muat();
    }).catch(err => notif(err.message, 'error'));
  });
}

function formTambahKader(data = null, hasil = null) {
  const v = id => document.getElementById(id).value;
  const html = `
    <div class="row g-4">
      <div class="col-md-6">
        <label class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
        <div class="input-group">
          <input id="fNik" class="form-control form-control-solid" maxlength="16" inputmode="numeric" placeholder="16 digit NIK">
        <button type="button" class="btn btn-success" id="btnCariNik">
            <i class="bx bx-search"></i> Cari
        </button>
        </div>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">No KK</label>
        <input id="fNoKk" class="form-control form-control-solid" maxlength="20" placeholder="16 digit No KK">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
        <input id="fNama" class="form-control form-control-solid" placeholder="Masukkan nama lengkap">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="fJk" class="form-select form-select-solid">
          <option value="">-- PILIH --</option>
          <option value="L">Laki-laki</option>
          <option value="P">Perempuan</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">Jabatan <span class="text-danger">*</span></label>
        <select id="fJabatan" class="form-select form-select-solid">
            <option value="" selected>-- PILIH JABATAN--</option>
          <option>Ketua</option>
          <option>Wakil Ketua</option>
          <option>Sekretaris</option>
          <option>Anggota</option>
        </select>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">No Hp (WhatsApp)</label>
        <input id="fHp" class="form-control form-control-solid" placeholder="Contoh: 08123456789">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">RW</label>
        <input id="fRw" class="form-control form-control-solid" maxlength="5" placeholder="01">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">RT</label>
        <input id="fRt" class="form-control form-control-solid" maxlength="5" placeholder="01">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Alamat</label>
        <textarea id="fAlamat" class="form-control form-control-solid" rows="2" placeholder="Masukkan alamat lengkap"></textarea>
      </div>
    </div>`;

  bukaFormPopup(`${data ? 'Edit' : 'Tambah'} Data Kader`, !!data, html, () => {
    const isiForm = {
      nik: v('fNik'), no_kk: v('fNoKk'), nama: v('fNama'), jenis_kelamin: v('fJk'),
      jabatan: v('fJabatan'), no_hp: v('fHp'), rw: v('fRw'), rt: v('fRt'), alamat: v('fAlamat'),
    };
    const isDataUmum = hasil?.tb_dashboard === 'data_umum_2026';
    const baseUrl = isDataUmum ? '/data-umum/detail' : '/pokja-3/kader';
    const req = data
      ? kirim(`${baseUrl}/${data.id}`, 'PUT', isiForm)
      : kirim(baseUrl, 'POST', { id_pertanyaan: ctx.id, id_kec: +ctx.kec, id_kel: +ctx.kel, ...isiForm });

    return req.then(() => {
      berubah = true;
      kembaliKeModalUtama = false;
      modalForm.hide();
      muat();
    }).catch(err => notif(err.message, 'error'));
  });

  if (data) {
    const set = (id, val) => { document.getElementById(id).value = val ?? ''; };
    set('fNik', data['NIK'] ?? data.nik);
    set('fNoKk', data['NO KK'] ?? data.no_kk);
    set('fNama', data['NAMA'] ?? data.nama);
    const jkRaw = data['JENIS KELAMIN'] ?? data.jenis_kelamin ?? '';
    set('fJk', jkRaw === 'LAKI-LAKI' ? 'L' : (jkRaw === 'PEREMPUAN' ? 'P' : jkRaw));
    set('fJabatan', data['JABATAN'] ?? data.jabatan ?? '');
    set('fHp', data['NO HP'] ?? data.no_hp);
    set('fRw', data['RW'] ?? data.rw);
    set('fRt', data['RT'] ?? data.rt);
    set('fAlamat', data['ALAMAT'] ?? data.alamat);
  } else if (hasil?.alias) {
    if (hasil.alias.endsWith('_l')) document.getElementById('fJk').value = 'L';
    if (hasil.alias.endsWith('_p')) document.getElementById('fJk').value = 'P';
  }

  document.getElementById('btnCariNik').onclick = () => {
    fetch(`/pokja-3/cari-nik?nik=${encodeURIComponent(v('fNik'))}`, { headers: { 'Accept': 'application/json' } })
      .then(async r => ({ ok: r.ok, j: await r.json() }))
      .then(({ ok, j }) => {
        if (!ok) return notif(j.message || 'NIK tidak ditemukan, lengkapi manual.', 'warning');
        const d = j.data;
        const set = (id, val) => { document.getElementById(id).value = val ?? ''; };
        set('fNoKk', d.no_kk); set('fNama', d.nama); set('fJk', d.jenis_kelamin);
        set('fHp', d.no_hp); set('fRw', d.rw); set('fRt', d.rt); set('fAlamat', d.alamat);
      });
  };
}

function formDetailPokja4(data = null) {
  const v = id => document.getElementById(id).value;
  const html = `
    <div class="row g-4">
      <div class="col-md-6">
        <label class="form-label fw-semibold">NIK <span class="text-danger">*</span></label>
        <div class="input-group">
          <input id="p4Nik" class="form-control form-control-solid" maxlength="20" inputmode="numeric" placeholder="16 digit NIK">
          <button class="btn btn-secondary" id="btnCariP4" type="button">Cari</button>
        </div>
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">No KK</label>
        <input id="p4NoKk" class="form-control form-control-solid" maxlength="30" placeholder="16 digit No KK">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Nama <span class="text-danger">*</span></label>
        <input id="p4Nama" class="form-control form-control-solid" placeholder="Masukkan nama lengkap">
      </div>
      <div class="col-md-6">
        <label class="form-label fw-semibold">Jenis Kelamin <span class="text-danger">*</span></label>
        <select id="p4Jk" class="form-select form-select-solid">
          <option value="">-- PILIH --</option>
          <option value="L">Laki-laki</option>
          <option value="P">Perempuan</option>
        </select>
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">RT</label>
        <input id="p4Rt" class="form-control form-control-solid" maxlength="5" placeholder="01">
      </div>
      <div class="col-md-3">
        <label class="form-label fw-semibold">RW</label>
        <input id="p4Rw" class="form-control form-control-solid" maxlength="5" placeholder="01">
      </div>
      <div class="col-12">
        <label class="form-label fw-semibold">Alamat</label>
        <textarea id="p4Alamat" class="form-control form-control-solid" rows="2" placeholder="Masukkan alamat lengkap"></textarea>
      </div>
    </div>`;

  bukaFormPopup(`${data ? 'Edit' : 'Tambah'} Data ${ctx.judulIndikator ?? ''}`, !!data, html, () => {
    const payload = {
      nik: v('p4Nik'),
      no_kk: v('p4NoKk'),
      nama: v('p4Nama'),
      jenis_kelamin: v('p4Jk'),
      rt: v('p4Rt'),
      rw: v('p4Rw'),
      alamat: v('p4Alamat'),
    };
    const req = data
      ? kirim(`/pokja-4/detail/${data.id}`, 'PUT', payload)
      : kirim('/pokja-4/detail', 'POST', {
          id_pertanyaan: ctx.id,
          id_kec: +ctx.kec,
          id_kel: +ctx.kel,
          ...payload,
        });

    return req.then(() => {
      berubah = true;
      kembaliKeModalUtama = false;
      modalForm.hide();
      muat();
    }).catch(err => notif(err.message, 'error'));
  });

  if (data) {
    const set = (id, val) => { document.getElementById(id).value = val ?? ''; };
    set('p4Nik', data['NIK'] ?? data.nik);
    set('p4NoKk', data['NO KK'] ?? data.no_kk);
    set('p4Nama', data['NAMA'] ?? data.nama);
    const jkRaw = data['JENIS KELAMIN'] ?? data.jenis_kelamin ?? '';
    set('p4Jk', jkRaw === 'LAKI-LAKI' ? 'L' : (jkRaw === 'PEREMPUAN' ? 'P' : jkRaw));
    set('p4Rt', data['RT'] ?? data.rt);
    set('p4Rw', data['RW'] ?? data.rw);
    set('p4Alamat', data['ALAMAT'] ?? data.alamat);
  }

  document.getElementById('btnCariP4').onclick = () => {
    fetch(`/pokja-4/cari-nik?nik=${encodeURIComponent(v('p4Nik'))}`, { headers: { 'Accept': 'application/json' } })
      .then(async r => ({ ok: r.ok, j: await r.json() }))
      .then(({ ok, j }) => {
        if (!ok) return notif(j.message || 'NIK tidak ditemukan, lengkapi manual.', 'warning');
        const d = j.data;
        const set = (id, val) => { document.getElementById(id).value = val ?? ''; };
        set('p4NoKk', d.no_kk);
        set('p4Nama', d.nama);
        set('p4Jk', d.jenis_kelamin);
        set('p4Rt', d.rt);
        set('p4Rw', d.rw);
        set('p4Alamat', d.alamat);
      });
  };
}

const OPSI_GKSTTB = {
  kesehatan: {
    judul: '1. Kesehatan',
    items: [
      'Peduli Stunting',
      'Menuju PHBS',
      'Peduli Kesehatan Keluarga',
    ],
  },
  kelestarian_lh: {
    judul: '2. Kelestarian Lingkungan Hidup',
    items: [
      'Siaga Kebakaran Lingkungan',
      'Mitigasi Bencana Alam',
      'Peduli Lingkungan',
    ],
  },
  perencanaan_sehat: {
    judul: '3. Perencanaan Sehat',
    items: [
      'Menuju Keluarga Sehat Berkualitas',
      'Menuju Keuangan Sehat',
      'Menuju Keluarga Sehat Pasangan Usia Subur',
    ],
  },
};

function formGkstb(alias, data = null) {
  const cfg = OPSI_GKSTTB[alias] || { judul: 'Kategori', items: [] };
  let terpilih = [];
  if (data && data['KATEGORI']) {
    try {
      terpilih = typeof data['KATEGORI'] === 'string' ? JSON.parse(data['KATEGORI']) : data['KATEGORI'];
    } catch { terpilih = []; }
  }

  const html = `
    <div class="mb-5">
      <label class="form-label fw-semibold">Project Name <span class="text-danger">*</span></label>
      <input id="gkProyek" class="form-control form-control-solid" placeholder="Masukkan Project Name" value="${esc(data ? data['NAMA PROYEK'] : '')}">
    </div>
    <div>
      <label class="form-label fw-bold d-block mb-3">${esc(cfg.judul)}</label>
      <div class="d-flex flex-column gap-3">
        ${cfg.items.map(item => `
          <label class="form-check form-check-custom form-check-solid">
            <input class="form-check-input gk-kat" type="checkbox" value="${esc(item)}" ${terpilih.includes(item) ? 'checked' : ''}>
            <span class="form-check-label text-gray-700">${esc(item)}</span>
          </label>`).join('')}
      </div>
    </div>`;

  bukaFormPopup(`${data ? 'Edit' : 'Tambah'} GKSTTB`, !!data, html, () => {
    const namaProyek = document.getElementById('gkProyek').value.trim();
    const kategori = [...document.querySelectorAll('.gk-kat:checked')].map(el => el.value);

    const req = data
      ? kirim(`/pokja-4/gkstb/${data.id}`, 'PUT', { nama_proyek: namaProyek, kategori })
      : kirim('/pokja-4/gkstb', 'POST', {
          id_pertanyaan: ctx.id,
          id_kec: +ctx.kec,
          id_kel: +ctx.kel,
          nama_proyek: namaProyek,
          kategori,
        });

    return req.then(() => {
      berubah = true;
      kembaliKeModalUtama = false;
      modalForm.hide();
      muat();
    }).catch(err => notif(err.message, 'error'));
  });
}

document.getElementById('modalPanduanGlobal').addEventListener('show.bs.modal', function () {
  const activeTab = document.querySelector('.tab-content .tab-pane.active');
  const modalBody = document.getElementById('modalPanduanBody');
  const sumberPanduan = activeTab ? activeTab.querySelector('.konten-panduan-tab') : null;

  modalBody.innerHTML = sumberPanduan
    ? sumberPanduan.innerHTML
    : '<p class="text-center text-muted my-5">Panduan untuk tab ini belum tersedia.</p>';
});
</script>
@endpush
@include('bo.pages.dashboard.modals.pokja2-modal')
@endsection