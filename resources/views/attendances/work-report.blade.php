@extends('layouts.app')

@section('title', 'Presensi & Lembur')

@use('App\Support\Format')
@use('App\Support\Month')

@php
  // Jam per baris tanpa desimal berlebih (4, 7,5); lembur dan baris TOTAL minimal satu desimal (3,0), seperti contoh klien.
  $jam = fn ($v) => $v === null ? '' : Format::number($v, 2);
  $dec = fn ($v) => $v === null ? '' : Format::decimal($v);
@endphp

@push('styles')
<style>
  /* Laporan Kerja: kertas A4 tegak, sama seperti contoh klien. */
  @media print { @page { size: A4 portrait; margin: 10mm; } }
</style>
@endpush

@section('content')
<div class="heading no-print">
  <div><div class="eyebrow">KEHADIRAN</div><h2>Laporan Kerja</h2></div>
  @include('attendances._tabs')
</div>

<form method="GET" action="{{ route('attendances.work-report') }}" class="wr-toolbar no-print">
  <label>Karyawan:
    <select name="worker" onchange="this.form.submit()">
      <option value="">Pilih karyawan</option>
      @foreach ($workers as $option)
        <option value="{{ $option->id }}" @selected($worker?->id === $option->id)>{{ $option->name }}</option>
      @endforeach
    </select>
  </label>
  <label>Periode:
    <input type="month" name="month" value="{{ Month::key($month) }}" onchange="this.form.submit()">
  </label>
  @if ($report)
    <div class="wr-actions">
      <a class="btn" href="{{ route('attendances.work-report.excel', ['worker' => $worker->id, 'month' => Month::key($month)]) }}">Ekspor Excel</a>
      <button type="button" class="btn primary" onclick="window.print()">🖨 Cetak / Print</button>
    </div>
  @endif
</form>

<div class="wr-paper">
  @if ($report)
    <div class="wr-title">
      <h3>{{ $report['title'] }}</h3>
      <p>{{ $report['name'] }}</p>
      <p>{{ $report['period'] }}</p>
    </div>

    <table class="wr-table">
      <thead>
        <tr>
          <th rowspan="2" class="wr-no">No.</th>
          <th rowspan="2" class="wr-date">Tanggal</th>
          <th colspan="3">I</th>
          <th colspan="3">II</th>
          <th rowspan="2">LEMBUR</th>
          <th rowspan="2" class="wr-num">Total Jam</th>
          <th rowspan="2" class="wr-num">Total Hari</th>
          <th rowspan="2" class="wr-note">Keterangan</th>
        </tr>
        <tr>
          <th>Mulai</th><th>Selesai</th><th>Jam</th>
          <th>Mulai</th><th>Selesai</th><th>Jam</th>
        </tr>
      </thead>
      <tbody>
        @foreach ($report['rows'] as $row)
          <tr>
            <td>{{ $row['no'] }}</td>
            <td>{{ $row['date_label'] }}</td>
            <td @class(['late' => $row['is_late']])>{{ $row['s1_in'] }}</td>
            <td>{{ $row['s1_out'] }}</td>
            <td>{{ $jam($row['s1_hours']) }}</td>
            <td>{{ $row['s2_in'] }}</td>
            <td>{{ $row['s2_out'] }}</td>
            <td>{{ $jam($row['s2_hours']) }}</td>
            <td>{{ $dec($row['ot_hours']) }}</td>
            <td>{{ $jam($row['total_hours']) }}</td>
            <td>{{ Format::number($row['total_days']) }}</td>
            <td class="wr-note">{{ $row['note'] }}</td>
          </tr>
        @endforeach
      </tbody>
      <tfoot>
        <tr>
          <td colspan="4" class="wr-total-label">TOTAL</td>
          <td>{{ $dec($report['totals']['s1_hours']) }}</td>
          <td colspan="2"></td>
          <td>{{ $dec($report['totals']['s2_hours']) }}</td>
          <td>{{ $dec($report['totals']['ot_hours']) }}</td>
          <td>{{ $dec($report['totals']['total_hours']) }}</td>
          <td>{{ $dec($report['totals']['total_days']) }}</td>
          <td></td>
        </tr>
      </tfoot>
    </table>
  @else
    <p class="empty">Pilih karyawan dan periode untuk menampilkan laporan kerja.</p>
  @endif
</div>
@endsection
