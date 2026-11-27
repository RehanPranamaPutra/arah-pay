@extends('layouts.app')

@section('title', 'Penggajian')

@use('App\Support\Format')
@use('App\Support\Month')

@section('content')
<div class="heading">
  <div><div class="eyebrow">PERHITUNGAN GAJI</div><h2>Penggajian</h2><p>Perhitungan upah kerja, lembur, kasbon, dan potongan per bulan.</p></div>
  <form method="GET" action="{{ route('payroll.index') }}" class="toolbar">
    <input type="month" name="month" value="{{ Month::key($month) }}" onchange="this.form.submit()">
    <a class="btn" href="{{ route('payroll.excel', ['month' => Month::key($month)]) }}">Ekspor Excel</a>
    <a class="btn" href="{{ route('payroll.export', ['month' => Month::key($month)]) }}">Ekspor CSV</a>
    <a class="btn primary" href="{{ route('payroll.slip', ['month' => Month::key($month)]) }}">Cetak Semua Slip</a>
  </form>
</div>

<div class="notice">
  Upah kerja = jam kerja dibayar ÷ 8 × gaji harian (maksimal 8 jam; kelebihannya masuk lembur).
  Lembur dengan aturan {{ Format::number($settings['six_hour_threshold'], 2) }} jam = 1 hari: kurang dari {{ Format::number($settings['six_hour_threshold'], 2) }} jam dibayar per jam, tepat {{ Format::number($settings['six_hour_threshold'], 2) }} jam = 1 upah harian, lebih dari itu = 1 upah harian + sisa jam × tarif lembur (contoh: lembur 8 jam = 1 hari + 2 jam). Aturan jam bisa berbeda per mandor atau pekerja.
  Hanya status Hadir yang dibayar. Urutan nilai: khusus pekerja, kelompok mandor, lalu pengaturan umum.
</div>

<div class="panel">
  <div class="panel-head"><div><h3>Pengaturan Umum</h3><p>Dipakai jika pekerja dan kelompok mandor tidak punya nilai sendiri.</p></div></div>
  <div class="panel-body">
    <form method="POST" action="{{ route('settings.update') }}">
      @csrf @method('PUT')
      <div class="formgrid">
        <div class="field"><label>Tarif lembur umum per jam (Rp)</label><input type="number" min="0" name="general_ot_rate" value="{{ old('general_ot_rate', $settings['general_ot_rate']) }}"></div>
        <div class="field"><label>Upah harian umum (Rp)</label><input type="number" min="0" name="general_daily_wage" value="{{ old('general_daily_wage', $settings['general_daily_wage']) }}"></div>
        <div class="field"><label>Aturan lembur umum (jam = 1 hari) *</label><input type="number" min="0" max="24" step=".5" name="six_hour_threshold" value="{{ old('six_hour_threshold', $settings['six_hour_threshold']) }}" required title="0 = semua lembur dibayar per jam"></div>
        <div class="field"><label>Batas jam kerja dibayar per hari *</label><input type="number" min="1" max="24" step=".5" name="cap_work_hours" value="{{ old('cap_work_hours', $settings['cap_work_hours']) }}" required></div>
        <div class="field"><label>Pembulatan menit lembur *</label>
          <select name="ot_rounding">
            <option value="floor_hour" @selected($settings['ot_rounding'] === 'floor_hour')>Dibulatkan ke bawah per jam penuh</option>
            <option value="none" @selected($settings['ot_rounding'] === 'none')>Tidak dibulatkan (dihitung per menit)</option>
          </select>
        </div>
        <div class="field"><label>Terlambat jika masuk Sesi I setelah</label><input type="time" name="late_after" value="{{ old('late_after', $settings['late_after']) }}"></div>
        <div class="field"><label>Kasbon melebihi gaji *</label>
          <select name="cash_advance_carry_over">
            <option value="1" @selected($settings['cash_advance_carry_over'] === '1')>Sisa dibawa ke bulan berikutnya</option>
            <option value="0" @selected($settings['cash_advance_carry_over'] === '0')>Tampilkan gaji bersih minus</option>
          </select>
        </div>
      </div>
      <div class="actions"><button class="btn primary">Simpan Pengaturan</button></div>
    </form>
    <p class="small-note">Batas jam kerja, pembulatan lembur, keterlambatan, dan kasbon masih menunggu konfirmasi klien. Nilai sementara sudah diisi sesuai usulan.</p>
  </div>
</div>

@foreach ($warnings as $warning)
  <div class="notice warn">⚠ {{ $warning }}</div>
@endforeach

<div class="panel">
  <div class="panel-head"><div><h3>Rincian Penggajian</h3><p>Periode {{ Month::label($month) }} · {{ $items->count() }} pekerja</p></div></div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Kelompok Mandor</th><th>Nama</th><th>Jabatan</th><th>Hari Hadir</th><th>Jam Kerja</th><th>Upah Kerja</th><th>Jam Lembur</th><th>Upah Lembur</th><th>Gaji Kotor</th><th>Kasbon</th><th>Potongan Lain</th><th>Gaji Bersih</th><th></th></tr></thead>
      <tbody>
        @forelse ($items as $i)
          <tr>
            <td>{{ $i['worker']->groupLabel() }}</td>
            <td>{{ $i['worker']->name }}</td>
            <td>{{ $i['worker']->position }}</td>
            <td>{{ $i['days_present'] }}</td>
            <td>{{ Format::hours($i['work_hours']) }}</td>
            <td>{{ Format::rupiah($i['work_pay']) }}</td>
            <td>{{ Format::hours($i['ot_hours']) }}</td>
            <td>{{ Format::rupiah($i['ot_pay']) }}</td>
            <td>{{ Format::rupiah($i['gross']) }}</td>
            <td>
              {{ Format::rupiah($i['cash_advance'] + $i['carry_in']) }}
              @if ($i['carry_in'] > 0)<br><span class="hint">termasuk sisa bulan lalu {{ Format::rupiah($i['carry_in']) }}</span>@endif
            </td>
            <td>{{ Format::rupiah($i['deduction']) }}</td>
            <td><b>{{ Format::rupiah($i['net']) }}</b>@if ($i['warnings']) <span class="pill orange" title="{{ implode(' ', $i['warnings']) }}">⚠</span>@endif</td>
            <td>
              <a class="btn soft" href="{{ route('payroll.slip', ['worker' => $i['worker']->id, 'month' => Month::key($month)]) }}">Slip</a>
              <a class="btn" href="{{ route('attendances.work-report', ['worker' => $i['worker']->id, 'month' => Month::key($month)]) }}">Rincian</a>
            </td>
          </tr>
        @empty
          <tr><td class="empty" colspan="13">Belum ada data pekerja aktif.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
