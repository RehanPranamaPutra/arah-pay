@extends('layouts.app')

@section('title', 'Data Pekerja')

@use('App\Support\Format')
@use('App\Models\Worker')

@php
  $w = $editing;
  $val = fn (string $field, $default = '') => old($field, $w?->{$field} ?? $default);
  $position = $val('position');
@endphp

@section('content')
<div class="heading"><div><div class="eyebrow">DATA MASTER</div><h2>Data Pekerja</h2><p>Kelola data pekerja dan aturan lembur.</p></div></div>

<div class="panel">
  <div class="panel-head"><h3>{{ $w ? 'Edit Data Pekerja: '.$w->name : 'Form Data Pekerja' }}</h3></div>
  <div class="panel-body">
    <form method="POST" action="{{ $w ? route('workers.update', $w) : route('workers.store') }}">
      @csrf
      @if ($w) @method('PUT') @endif
      <div class="formgrid">
        <div class="field"><label>Nama *</label><input name="name" value="{{ $val('name') }}" required></div>
        <div class="field"><label>NIK</label><input name="nik" value="{{ $val('nik') }}" placeholder="Boleh kosong"></div>
        <div class="field"><label>Alamat</label><input name="address" value="{{ $val('address') }}"></div>
        <div class="field"><label>Jabatan *</label>
          <input name="position" id="wrole" list="position-list" value="{{ $position }}" placeholder="Ketik jabatan, misal Welder" maxlength="50" autocomplete="off" required>
        </div>
        <div class="field"><label>Gaji harian (Rp)</label><input name="daily_wage" type="number" min="0" value="{{ $val('daily_wage') }}" placeholder="Kosong = ikut mandor / umum"></div>
        <div class="field"><label>Kelompok mandor</label>
          <input name="foreman_name" id="wmandor" list="foreman-list" value="{{ old('foreman_name', $w?->foreman?->name) }}" placeholder="Ketik nama mandor, kosong = tanpa mandor" autocomplete="off">
        </div>
        <div class="field"><label>Aturan lembur khusus (jam = 1 hari)</label>
          <input name="ot_day_hours_override" type="number" min="0" max="24" step=".5" value="{{ $val('ot_day_hours_override') }}" placeholder="Kosong = ikut mandor / umum">
        </div>
        <div class="field"><label>Tarif lembur khusus/jam (Rp)</label><input name="ot_rate_override" type="number" min="0" value="{{ $val('ot_rate_override') }}"></div>
        <div class="field"><label>Status</label>
          <select name="status">
            <option value="{{ Worker::STATUS_ACTIVE }}" @selected($val('status', Worker::STATUS_ACTIVE) === Worker::STATUS_ACTIVE)>Aktif</option>
            <option value="{{ Worker::STATUS_INACTIVE }}" @selected($val('status') === Worker::STATUS_INACTIVE)>Nonaktif</option>
          </select>
        </div>
      </div>
      <datalist id="position-list">
        @foreach ($positions as $option)<option value="{{ $option }}">@endforeach
      </datalist>
      <datalist id="foreman-list">
        @foreach ($foremen as $foreman)
          @continue($w && $foreman->id === $w->id)
          <option value="{{ $foreman->name }}">
        @endforeach
      </datalist>
      <div class="actions">
        <button class="btn primary">{{ $w ? 'Simpan Perubahan' : 'Simpan Pekerja' }}</button>
        <a class="btn" href="{{ route('workers.index') }}">Bersihkan</a>
      </div>
    </form>
    <p class="hint">
      Jabatan dan kelompok mandor diketik manual; saran muncul saat mengetik. Untuk mandor, isi jabatan <b>Mandor</b>, lalu ketik namanya di Kelompok mandor anggota.
      Aturan lembur: isi jumlah jam lembur yang dihitung 1 hari (misal 6 → lembur 8 jam = 1 hari + 2 jam × tarif). Isi 0 jika semua lembur dibayar per jam.
      Nilai khusus pekerja mengesampingkan aturan mandor; kosongkan untuk ikut aturan mandor, lalu pengaturan umum.
    </p>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><div><h3>Aturan Lembur Mandor</h3><p>Aturan bawaan untuk anggota kelompok. Kosong = ikut pengaturan umum di halaman Penggajian.</p></div></div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Mandor</th><th>Anggota</th><th>Aturan lembur (jam = 1 hari)</th><th>Tarif lembur/jam</th><th>Upah harian kelompok</th><th>Aksi</th></tr></thead>
      <tbody>
        @forelse ($foremen as $foreman)
          <tr>
            <td>{{ $foreman->name }}</td>
            <td>{{ $foreman->members_count }} pekerja</td>
            <td><input type="number" name="group_ot_day_hours" min="0" max="24" step=".5" placeholder="Umum ({{ Format::number($generalOtDayHours) }})" value="{{ $foreman->group_ot_day_hours !== null ? Format::number($foreman->group_ot_day_hours, 2) : '' }}" form="group-{{ $foreman->id }}"></td>
            <td><input type="number" name="group_ot_rate" min="0" placeholder="Tarif umum" value="{{ $foreman->group_ot_rate }}" form="group-{{ $foreman->id }}"></td>
            <td><input type="number" name="group_daily_wage" min="0" placeholder="Upah umum" value="{{ $foreman->group_daily_wage }}" form="group-{{ $foreman->id }}"></td>
            <td>
              <form method="POST" action="{{ route('workers.group-rule', $foreman) }}" id="group-{{ $foreman->id }}">
                @csrf @method('PATCH')
                <button class="btn primary">Simpan</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td class="empty" colspan="6">Belum ada mandor.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div><h3>Daftar Pekerja</h3><p>{{ $workers->count() }} ditampilkan dari {{ $total }} pekerja</p></div>
    <div class="toolbar">
      <form method="GET" action="{{ route('workers.index') }}"><input name="q" value="{{ $search }}" placeholder="Cari nama atau NIK"></form>
      <form method="POST" action="{{ route('workers.import') }}" enctype="multipart/form-data">
        @csrf
        <label class="btn" for="excelFile">Impor Excel</label>
        <input id="excelFile" name="file" type="file" accept=".xlsx,.xls,.csv" hidden onchange="this.form.submit()">
      </form>
      <a class="btn" href="{{ route('workers.template') }}">Template Excel</a>
    </div>
  </div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>No</th><th>Nama</th><th>NIK</th><th>Alamat</th><th>Jabatan</th><th>Mandor</th><th>Gaji Harian</th><th>Status</th><th>Aksi</th></tr></thead>
      <tbody>
        @forelse ($workers as $worker)
          <tr>
            <td>{{ $loop->iteration }}</td>
            <td><b>{{ $worker->name }}</b></td>
            <td>{{ $worker->nik ?: '-' }}</td>
            <td>{{ $worker->address ?: '-' }}</td>
            <td>{{ $worker->position }}</td>
            <td>{{ $worker->isForeman() ? 'Mandor sendiri' : ($worker->foreman?->name ?? '-') }}</td>
            <td>{{ $worker->daily_wage !== null ? Format::rupiah($worker->daily_wage) : 'Ikut kelompok' }}</td>
            <td><span @class(['pill', 'gray' => ! $worker->isActive()])>{{ $worker->statusLabel() }}</span></td>
            <td>
              <a class="btn" href="{{ route('workers.edit', $worker) }}">Edit</a>
              <form method="POST" action="{{ route('workers.destroy', $worker) }}" style="display:inline" onsubmit="return confirm(@js('Hapus '.$worker->name.'? Jika sudah punya data presensi/kasbon/potongan, pekerja hanya dinonaktifkan.'))">
                @csrf @method('DELETE')
                <button class="btn danger">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td class="empty" colspan="9">Belum ada data pekerja.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
// Sama seperti prototipe: jabatan Mandor tidak punya mandor.
document.getElementById('wrole').addEventListener('change', function () {
  if (this.value.trim().toLowerCase() === 'mandor') document.getElementById('wmandor').value = '';
});
</script>
@endpush
