@extends('layouts.app')

@section('title', 'Presensi & Lembur')

@use('App\Support\Format')
@use('App\Support\Month')
@use('App\Models\Attendance')
@use('App\Services\PayrollCalculator')

@php
  $a = $editing;
  $timeVal = fn (string $field, string $default) => old($field, $a ? $a->time($field) : $default);
@endphp

@section('content')
<div class="heading">
  <div><div class="eyebrow">KEHADIRAN</div><h2>Presensi & Lembur</h2><p>Catat jam kerja dua sesi dan lembur harian.</p></div>
  @include('attendances._tabs')
</div>

<div class="panel">
  <div class="panel-head"><h3>{{ $a ? 'Edit Presensi' : 'Input Presensi' }}</h3></div>
  <div class="panel-body">
    <form method="POST" action="{{ $a ? route('attendances.update', $a) : route('attendances.store') }}">
      @csrf
      @if ($a) @method('PUT') @endif
      <div class="formgrid">
        @if ($a)
          <div class="field"><label>Tanggal *</label><input type="date" name="date" value="{{ old('date', $a->date->toDateString()) }}" required></div>
        @else
          <div class="field"><label>Tanggal * <span style="font-weight:400">(s/d boleh kosong untuk 1 hari)</span></label>
            <div style="display:flex;gap:6px;align-items:center">
              <input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required aria-label="Dari tanggal">
              <span>s/d</span>
              <input type="date" name="date_to" value="{{ old('date_to') }}" aria-label="Sampai tanggal" title="Maksimal 31 hari">
            </div>
          </div>
        @endif
        <div class="field"><label>Pekerja *</label>
          <select name="worker_id" required>
            <option value="">Pilih pekerja</option>
            @foreach ($workers as $worker)
              <option value="{{ $worker->id }}" @selected((string) old('worker_id', $a?->worker_id) === (string) $worker->id)>{{ $worker->name }}{{ $worker->nik ? ' — '.$worker->nik : '' }}</option>
            @endforeach
          </select>
        </div>
        <div class="field"><label>Status</label>
          <select name="status">
            @foreach (Attendance::STATUSES as $status => $label)
              <option value="{{ $status }}" @selected(old('status', $a?->status ?? 'hadir') === $status)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="field"><label>Sesi I masuk</label><input type="time" name="session1_in" value="{{ $timeVal('session1_in', '08:00') }}"></div>
        <div class="field"><label>Sesi I keluar</label><input type="time" name="session1_out" value="{{ $timeVal('session1_out', '12:00') }}"></div>
        <div class="field"><label>Keterangan / lokasi kerja</label><input name="work_location" value="{{ old('work_location', $a?->work_location) }}" placeholder="Misal Bintan"></div>
        <div class="field"><label>Sesi II masuk</label><input type="time" name="session2_in" value="{{ $timeVal('session2_in', '13:00') }}"></div>
        <div class="field"><label>Sesi II keluar</label><input type="time" name="session2_out" value="{{ $timeVal('session2_out', '17:00') }}"></div>
        <div class="field"><label>Catatan</label><input name="note" value="{{ old('note', $a?->note) }}"></div>
        <div class="field"><label>Mulai lembur</label><input type="time" name="ot_start" value="{{ $timeVal('ot_start', '') }}"></div>
        <div class="field"><label>Selesai lembur</label><input type="time" name="ot_end" value="{{ $timeVal('ot_end', '') }}"></div>
        <div class="field"><label>Total jam (otomatis)</label><input id="hoursPreview" readonly tabindex="-1"></div>
      </div>
      <div class="actions">
        @unless ($a)
          <label><input type="checkbox" name="skip_sunday" value="1" @checked(old('skip_sunday'))> Lewati hari Minggu (jika pakai rentang)</label>
        @endunless
        <button class="btn primary">{{ $a ? 'Simpan Perubahan' : 'Simpan Presensi' }}</button>
        <a class="btn" href="{{ route('attendances.index', ['month' => Month::key($month)]) }}">Bersihkan</a>
      </div>
    </form>
    <p class="hint">Jam kerja dihitung otomatis dari Sesi I + Sesi II (istirahat tidak dihitung), maksimal {{ Format::number($capHours) }} jam sehari; kelebihannya dihitung lembur. Jam lembur dicatat terpisah dan boleh melewati tengah malam. Untuk Izin/Sakit/Alpa, jam tidak perlu diisi.@unless ($a) Isi "Sampai tanggal" untuk mencatat beberapa hari sekaligus (misal 01/07–15/07) dengan jam yang sama; tanggal yang sudah terisi dilewati. Gaji tetap dihitung per hari lalu dijumlah per bulan.@endunless</p>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <div><h3>Daftar Presensi</h3><p>Periode {{ Month::label($month) }} · {{ $rows->count() }} catatan</p></div>
    <div class="toolbar">
    <form method="GET" action="{{ route('attendances.index') }}" class="toolbar">
      <input type="month" name="month" value="{{ Month::key($month) }}" onchange="this.form.submit()">
      <input name="q" value="{{ $search }}" placeholder="Cari nama pekerja">
      <a class="btn" href="{{ route('attendances.export', ['month' => Month::key($month)]) }}">Ekspor CSV</a>
    </form>
    <form method="POST" action="{{ route('attendances.import') }}" enctype="multipart/form-data" title="File gaji dengan lembar LAPORAN KERJA per pekerja">
      @csrf
      <label class="btn" for="attendanceFile">Impor Excel</label>
      <input id="attendanceFile" name="file" type="file" accept=".xlsx,.xls" hidden onchange="this.form.submit()">
    </form>
    </div>
  </div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Tanggal</th><th>Nama</th><th>Jabatan</th><th>Sesi I</th><th>Sesi II</th><th>Jam Kerja</th><th>Mulai Lembur</th><th>Selesai Lembur</th><th>Jam Lembur</th><th>Status</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody>
        @forelse ($rows as ['attendance' => $row, 'result' => $result])
          <tr>
            <td>{{ Format::date($row->date) }}</td>
            <td>{{ $row->worker->name }}</td>
            <td>{{ $row->worker->position }}</td>
            <td>
              @if ($row->session1_in)
                <span @class(['pill orange' => $row->is_late])>{{ $row->time('session1_in') }}</span>–{{ $row->time('session1_out') }}
              @else - @endif
            </td>
            <td>{{ $row->session2_in ? $row->time('session2_in').'–'.$row->time('session2_out') : '-' }}</td>
            <td>{{ $result['present'] ? Format::hours($result['paid_hours']) : '-' }}</td>
            <td>{{ $row->time('ot_start') ?: '-' }}</td>
            <td>{{ $row->time('ot_end') ?: '-' }}</td>
            <td>{{ PayrollCalculator::otHoursLabel($result) }}</td>
            <td><span @class(['pill', 'gray' => ! $result['present']])>{{ $row->statusLabel() }}</span></td>
            <td>{{ collect([$row->work_location, $row->note])->filter()->implode(' · ') ?: '-' }}</td>
            <td>
              <a class="btn" href="{{ route('attendances.edit', $row) }}">Edit</a>
              <form method="POST" action="{{ route('attendances.destroy', $row) }}" class="inline" onsubmit="return confirm('Hapus catatan presensi?')">
                @csrf @method('DELETE')
                <button class="btn danger">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td class="empty" colspan="12">Belum ada presensi.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection

@push('scripts')
<script>
// Pratinjau jam: hanya tampilan. Angka resmi tetap dihitung server (PayrollCalculator).
(function () {
  const form = document.getElementById('hoursPreview').form;
  const cap = {{ (float) $capHours }} * 60;
  const floorHour = @js($otRounding === 'floor_hour');
  const val = name => form.elements[name].value;
  const minutes = (a, b) => {
    if (!a || !b) return 0;
    const toMin = t => +t.slice(0, 2) * 60 + +t.slice(3, 5);
    const d = toMin(b) - toMin(a);
    return d < 0 ? d + 1440 : d;
  };
  const fmt = m => (Math.round(m / 60 * 100) / 100).toString().replace('.', ',') + ' jam';
  function update() {
    if (val('status') !== 'hadir') { form.elements.hoursPreview.value = '-'; return; }
    const work = minutes(val('session1_in'), val('session1_out')) + minutes(val('session2_in'), val('session2_out'));
    let ot = minutes(val('ot_start'), val('ot_end')) + Math.max(0, work - cap);
    if (floorHour) ot = Math.floor(ot / 60) * 60;
    form.elements.hoursPreview.value = 'Kerja ' + fmt(Math.min(work, cap)) + (ot ? ' · Lembur ' + fmt(ot) : '');
  }
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  update();
})();
</script>
@endpush
