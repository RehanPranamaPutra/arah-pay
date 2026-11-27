@extends('layouts.app')

@section('title', 'Presensi & Lembur')

@use('App\Support\Format')
@use('App\Support\Month')
@use('App\Services\PeriodRecap')

@section('content')
<div class="heading no-print">
  <div><div class="eyebrow">KEHADIRAN</div><h2>Rekap Periode</h2><p>Baris = pekerja, kolom = tanggal. Isi sel = jam kerja dibayar + jam lembur. I = Izin, S = Sakit, A = Alpa.</p></div>
  @include('attendances._tabs')
</div>

<div class="panel">
  <div class="panel-head">
    <div><h3>Rekap Presensi {{ Month::label($recap['month']) }}</h3><p>{{ $recap['totals']['days_present'] }} hari hadir · {{ Format::hours($recap['totals']['ot_hours']) }} lembur</p></div>
    <form method="GET" action="{{ route('attendances.recap') }}" class="toolbar no-print">
      <input type="month" name="month" value="{{ Month::key($recap['month']) }}" onchange="this.form.submit()">
      <button type="button" class="btn" onclick="window.print()">Cetak</button>
      <a class="btn" href="{{ route('attendances.recap.excel', ['month' => Month::key($recap['month'])]) }}">Ekspor Excel</a>
    </form>
  </div>
  <div class="tablewrap">
    <table class="report-table recap-table">
      <thead>
        <tr>
          <th>No</th><th>Nama</th>
          @foreach ($recap['dates'] as $date)
            <th @class(['sunday' => $date->isSunday()])>{{ $date->day }}</th>
          @endforeach
          <th>Hadir</th><th>Total Hari</th><th>Jam Lembur</th><th>Total Upah</th>
        </tr>
      </thead>
      <tbody>
        @php $no = 0; @endphp
        @forelse ($recap['groups'] as $group)
          <tr class="group-head"><td colspan="{{ $recap['dates']->count() + 6 }}" style="text-align:left">Kelompok Mandor: {{ $group['label'] }}</td></tr>
          @foreach ($group['rows'] as $row)
            <tr>
              <td>{{ ++$no }}</td>
              <td style="text-align:left">{{ $row['worker']->isForeman() ? '★ ' : '' }}{{ $row['worker']->name }}</td>
              @foreach ($recap['dates'] as $date)
                @php $cell = $row['cells'][$date->toDateString()]; @endphp
                <td @class(['late' => $cell['is_late'], 'sunday' => $date->isSunday()])>{{ $cell['text'] }}</td>
              @endforeach
              <td>{{ $row['days_present'] }}</td>
              <td>{{ Format::number($row['paid_days']) }}</td>
              <td>{{ Format::number($row['ot_hours'], 2) }}</td>
              <td>{{ Format::rupiah($row['gross']) }}</td>
            </tr>
          @endforeach
        @empty
          <tr><td class="empty" colspan="{{ $recap['dates']->count() + 6 }}">Belum ada data di periode ini.</td></tr>
        @endforelse
      </tbody>
      @if ($recap['groups']->isNotEmpty())
        <tfoot>
          <tr>
            <td colspan="2">TOTAL</td>
            @foreach ($recap['dates'] as $date)
              @php $t = $recap['columnTotals'][$date->toDateString()]; @endphp
              <td>{{ PeriodRecap::hoursText($t['work_hours'], $t['ot_hours']) }}</td>
            @endforeach
            <td>{{ $recap['totals']['days_present'] }}</td>
            <td>{{ Format::number($recap['totals']['paid_days']) }}</td>
            <td>{{ Format::number($recap['totals']['ot_hours'], 2) }}</td>
            <td>{{ Format::rupiah($recap['totals']['gross']) }}</td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>
</div>
@endsection
