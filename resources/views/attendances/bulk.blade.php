@extends('layouts.app')

@section('title', 'Presensi & Lembur')

@use('App\Support\Format')
@use('App\Models\Attendance')

@section('content')
<div class="heading">
  <div><div class="eyebrow">KEHADIRAN</div><h2>Input Massal per Mandor</h2><p>Isi presensi satu kelompok mandor sekaligus, untuk satu tanggal atau rentang tanggal (misal 1–5). Jam bawaan 08:00–12:00 dan 13:00–17:00, cukup ubah yang berbeda.</p></div>
  @include('attendances._tabs')
</div>

<div class="panel">
  <div class="panel-body" style="padding-top:18px">
    <form method="GET" action="{{ route('attendances.bulk') }}" class="toolbar">
      <label>Dari <input type="date" name="date" value="{{ $date->toDateString() }}" required></label>
      <label>Sampai <input type="date" name="date_to" value="{{ $dateTo->toDateString() }}" title="Kosongkan atau samakan untuk satu hari. Maksimal 31 hari."></label>
      <select name="foreman" required>
        <option value="">Pilih kelompok mandor</option>
        @foreach ($foremen as $foreman)
          <option value="{{ $foreman->id }}" @selected($group === (string) $foreman->id)>{{ $foreman->name }}</option>
        @endforeach
        <option value="none" @selected($group === 'none')>Belum ditetapkan ke mandor</option>
      </select>
      <button class="btn primary">Tampilkan</button>
    </form>
  </div>
</div>

@if ($group !== '')
  <form method="POST" action="{{ route('attendances.bulk.store') }}">
    @csrf
    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
    <input type="hidden" name="date_to" value="{{ $dateTo->toDateString() }}">
    <input type="hidden" name="foreman" value="{{ $group }}">
    <div class="panel">
      <div class="panel-head">
        @if ($isRange)
          <div><h3>Presensi {{ Format::date($date) }} – {{ Format::date($dateTo) }} ({{ $days }} hari)</h3><p>{{ $rows->count() }} pekerja · jam di bawah dipakai untuk setiap tanggal · hapus centang untuk melewati pekerja</p></div>
        @else
          <div><h3>Presensi {{ $date->locale('id')->translatedFormat('l') }}, {{ Format::date($date) }}</h3><p>{{ $rows->count() }} pekerja · hapus centang untuk melewati pekerja</p></div>
        @endif
        <div class="toolbar">
          <input id="bulkLocation" placeholder="Keterangan untuk semua">
          <button type="button" class="btn" onclick="document.querySelectorAll('.bulk-location').forEach(el => el.value = document.getElementById('bulkLocation').value)">Terapkan</button>
        </div>
      </div>
      <div class="tablewrap">
        <table class="grid-input">
          <thead><tr><th>Simpan</th><th>Nama</th><th>Status</th><th>Sesi I masuk</th><th>Sesi I keluar</th><th>Sesi II masuk</th><th>Sesi II keluar</th><th>Mulai lembur</th><th>Selesai lembur</th><th>Keterangan</th><th>Catatan</th></tr></thead>
          <tbody>
            @forelse ($rows as $row)
              @php
                $id = $row['worker']->id;
                $v = fn (string $field) => old("rows.$id.$field", $row['values'][$field] ?? '');
              @endphp
              <tr>
                <td><input type="checkbox" name="rows[{{ $id }}][save]" value="1" @checked(old("rows.$id.save", old() ? null : 1))></td>
                <td><b>{{ $row['worker']->isForeman() ? '★ ' : '' }}{{ $row['worker']->name }}</b>@if ($row['exists'])<br><span class="pill">{{ $isRange ? $row['exists'].' hari sudah diisi' : 'sudah diisi' }}</span>@endif</td>
                <td>
                  <select name="rows[{{ $id }}][status]">
                    @foreach (Attendance::STATUSES as $status => $label)
                      <option value="{{ $status }}" @selected($v('status') === $status)>{{ $label }}</option>
                    @endforeach
                  </select>
                </td>
                @foreach (['session1_in', 'session1_out', 'session2_in', 'session2_out', 'ot_start', 'ot_end'] as $field)
                  <td><input type="time" name="rows[{{ $id }}][{{ $field }}]" value="{{ $v($field) }}"></td>
                @endforeach
                <td><input class="bulk-location" name="rows[{{ $id }}][work_location]" value="{{ $v('work_location') }}" placeholder="Misal Bintan"></td>
                <td><input name="rows[{{ $id }}][note]" value="{{ $v('note') }}"></td>
              </tr>
            @empty
              <tr><td class="empty" colspan="11">Tidak ada pekerja aktif di kelompok ini.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if ($rows->isNotEmpty())
        <div class="panel-body">
          @if ($isRange)
            <div class="toolbar">
              <label><input type="checkbox" name="skip_sunday" value="1" @checked(old('skip_sunday'))> Lewati hari Minggu</label>
              <label><input type="checkbox" name="overwrite" value="1" @checked(old('overwrite'))> Timpa presensi yang sudah ada</label>
            </div>
          @endif
          <div class="actions"><button class="btn primary">Simpan Presensi Kelompok</button></div>
          @if ($isRange)
            <p class="hint">Tanggal yang sudah punya presensi dilewati, kecuali "Timpa" dicentang. Hari dengan lembur atau tidak masuk bisa diubah satu per satu sesudahnya di Presensi & Lembur. Gaji tetap dihitung per hari lalu dijumlah per bulan.</p>
          @else
            <p class="hint">Presensi yang sudah ada pada tanggal ini akan diperbarui. Untuk Izin/Sakit/Alpa, jam diabaikan.</p>
          @endif
        </div>
      @endif
    </div>
  </form>
@endif
@endsection
