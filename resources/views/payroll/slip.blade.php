@extends('layouts.app')

@section('title', 'Slip Gaji')

@use('App\Support\Format')
@use('App\Support\Month')
@use('App\Services\PayrollCalculator')

@section('content')
<div class="heading no-print">
  <div><div class="eyebrow">PENGGAJIAN</div><h2>Slip Gaji</h2><p>{{ $single ? 'Slip gaji pekerja' : $slips->count().' slip gaji' }} periode {{ Month::label($month) }}. Untuk PDF, pilih "Simpan sebagai PDF" saat mencetak.</p></div>
  <div class="toolbar">
    <a class="btn" href="{{ route('payroll.index', ['month' => Month::key($month)]) }}">Kembali</a>
    <button type="button" class="btn primary" onclick="window.print()">Cetak / Simpan PDF</button>
  </div>
</div>

@forelse ($slips as $slip)
  @php
    $w = $slip['worker'];
    $days = $slip['rows']->filter(fn ($r) => $r['attendance']);
  @endphp
  <div class="panel slip">
    <div class="slip-head">
      <div><b>PT ARAH ENERGI INDONESIA</b><br><span>ArahPay · Sistem Penggajian</span></div>
      <div class="slip-title"><b>SLIP GAJI</b><br><span>Periode {{ Month::label($month) }}</span></div>
    </div>

    <div class="slip-info">
      <div><span>Nama</span><b>{{ $w->name }}</b></div>
      <div><span>NIK</span><b>{{ $w->nik ?: '-' }}</b></div>
      <div><span>Jabatan</span><b>{{ $w->position }}</b></div>
      <div><span>Kelompok mandor</span><b>{{ $w->groupLabel() }}</b></div>
      <div><span>Upah harian</span><b>{{ $slip['rates']['daily_wage'] !== null ? Format::rupiah($slip['rates']['daily_wage']) : '-' }}</b></div>
      <div><span>Lembur</span><b>{{ PayrollCalculator::otRuleLabel($slip['rates']['ot_day_hours']) }} · {{ $slip['rates']['ot_rate'] !== null ? Format::rupiah($slip['rates']['ot_rate']).'/jam' : 'tarif belum diisi' }}</b></div>
    </div>

    <table class="report-table">
      <thead><tr><th>Tanggal</th><th>Status</th><th>Jam Kerja</th><th>Hari</th><th>Upah Kerja</th><th>Jam Lembur</th><th>Upah Lembur</th><th>Total</th></tr></thead>
      <tbody>
        @forelse ($days as $row)
          @php $r = $row['result']; @endphp
          <tr>
            <td>{{ Format::date($row['date']) }}</td>
            <td>{{ $row['attendance']->statusLabel() }}</td>
            <td>{{ $r['present'] ? Format::number($r['paid_hours'], 2) : '-' }}</td>
            <td>{{ $r['present'] ? Format::number($r['days']) : '-' }}</td>
            <td>{{ Format::rupiah($r['work_pay']) }}</td>
            <td>{{ $r['ot_hours'] > 0 ? PayrollCalculator::otHoursLabel($r) : '-' }}</td>
            <td>{{ Format::rupiah($r['ot_pay']) }}</td>
            <td>{{ Format::rupiah($r['total']) }}</td>
          </tr>
        @empty
          <tr><td colspan="8" class="empty">Tidak ada presensi di periode ini.</td></tr>
        @endforelse
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2">TOTAL · {{ $slip['days_present'] }} hari hadir</td>
          <td>{{ Format::number($slip['work_hours'], 2) }}</td>
          <td>{{ Format::number($slip['paid_days']) }}</td>
          <td>{{ Format::rupiah($slip['work_pay']) }}</td>
          <td>{{ Format::number($slip['ot_hours'], 2) }}</td>
          <td>{{ Format::rupiah($slip['ot_pay']) }}</td>
          <td>{{ Format::rupiah($slip['gross']) }}</td>
        </tr>
      </tfoot>
    </table>

    <div class="slip-summary">
      <div><span>Upah kerja</span><b>{{ Format::rupiah($slip['work_pay']) }}</b></div>
      <div><span>Upah lembur</span><b>{{ Format::rupiah($slip['ot_pay']) }}</b></div>
      <div class="line"><span>Gaji kotor</span><b>{{ Format::rupiah($slip['gross']) }}</b></div>
      <div><span>Kasbon</span><b>− {{ Format::rupiah($slip['cash_advance']) }}</b></div>
      @if ($slip['carry_in'] > 0)
        <div><span>Sisa kasbon bulan lalu</span><b>− {{ Format::rupiah($slip['carry_in']) }}</b></div>
      @endif
      <div><span>Potongan lain</span><b>− {{ Format::rupiah($slip['deduction']) }}</b></div>
      <div class="line net"><span>GAJI BERSIH</span><b>{{ Format::rupiah($slip['net']) }}</b></div>
      @if ($slip['carry_out'] > 0)
        <div><span>Sisa dibawa ke bulan berikutnya</span><b>{{ Format::rupiah($slip['carry_out']) }}</b></div>
      @endif
    </div>

    @foreach ($slip['warnings'] as $warning)
      <div class="notice warn">⚠ {{ $warning }}</div>
    @endforeach

    <div class="slip-sign">
      <div>Diterima oleh,<br><br><br><br>( {{ $w->name }} )</div>
      <div>Disetujui oleh,<br><br><br><br>( ........................ )</div>
    </div>
  </div>
@empty
  <div class="panel"><div class="panel-body" style="padding-top:18px"><p class="empty">Belum ada gaji di periode ini.</p></div></div>
@endforelse
@endsection
