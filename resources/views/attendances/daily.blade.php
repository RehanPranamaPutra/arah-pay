@extends('layouts.app')

@section('title', 'Presensi & Lembur')

@use('App\Support\Format')

@section('content')
<div class="heading">
  <div><div class="eyebrow">KEHADIRAN</div><h2>Tabel Presensi Harian</h2><p>Presensi satu tanggal, dikelompokkan per mandor, dengan subtotal dan total.</p></div>
  @include('attendances._tabs')
</div>

<div class="panel">
  <div class="panel-head">
    <div><h3>Presensi {{ $date->locale('id')->translatedFormat('l') }}, {{ Format::date($date) }}</h3><p>{{ $total['present'] }} pekerja hadir</p></div>
    <form method="GET" action="{{ route('attendances.daily') }}" class="toolbar no-print">
      <input type="date" name="date" value="{{ $date->toDateString() }}" onchange="this.form.submit()">
      <button type="button" class="btn" onclick="window.print()">Cetak</button>
    </form>
  </div>
  <div class="tablewrap">
    <table class="report-table">
      <thead>
        <tr><th>No</th><th>Nama</th><th>Jabatan</th><th>Status</th><th>Sesi I</th><th>Sesi II</th><th>Jam Kerja</th><th>Jam Lembur</th><th>Upah Kerja</th><th>Upah Lembur</th><th>Total Upah</th></tr>
      </thead>
      <tbody>
        @forelse ($groups as $group)
          <tr class="group-head"><td colspan="11" style="text-align:left">Kelompok Mandor: {{ $group['label'] }}</td></tr>
          @foreach ($group['rows'] as ['worker' => $worker, 'attendance' => $a, 'result' => $r])
            <tr>
              <td>{{ $loop->iteration }}</td>
              <td style="text-align:left">{{ $worker->isForeman() ? '★ ' : '' }}{{ $worker->name }}</td>
              <td>{{ $worker->position }}</td>
              <td>{{ $a->statusLabel() }}</td>
              <td @class(['late' => $a->is_late])>{{ $a->session1_in ? $a->time('session1_in').'–'.$a->time('session1_out') : '-' }}</td>
              <td>{{ $a->session2_in ? $a->time('session2_in').'–'.$a->time('session2_out') : '-' }}</td>
              <td>{{ Format::number($r['paid_hours'], 2) }}</td>
              <td>{{ Format::number($r['ot_hours'], 2) }}</td>
              <td>{{ Format::rupiah($r['work_pay']) }}</td>
              <td>{{ Format::rupiah($r['ot_pay']) }}</td>
              <td>{{ Format::rupiah($r['total']) }}</td>
            </tr>
          @endforeach
          <tr class="subtotal">
            <td colspan="6" style="text-align:left">Subtotal {{ $group['label'] }} · {{ $group['totals']['present'] }} hadir</td>
            <td>{{ Format::number($group['totals']['work_hours'], 2) }}</td>
            <td>{{ Format::number($group['totals']['ot_hours'], 2) }}</td>
            <td>{{ Format::rupiah($group['totals']['work_pay']) }}</td>
            <td>{{ Format::rupiah($group['totals']['ot_pay']) }}</td>
            <td>{{ Format::rupiah($group['totals']['total']) }}</td>
          </tr>
        @empty
          <tr><td class="empty" colspan="11">Belum ada presensi pada tanggal ini.</td></tr>
        @endforelse
      </tbody>
      @if ($groups->isNotEmpty())
        <tfoot>
          <tr class="grand-total">
            <td colspan="6" style="text-align:left">TOTAL · {{ $total['present'] }} hadir</td>
            <td>{{ Format::number($total['work_hours'], 2) }}</td>
            <td>{{ Format::number($total['ot_hours'], 2) }}</td>
            <td>{{ Format::rupiah($total['work_pay']) }}</td>
            <td>{{ Format::rupiah($total['ot_pay']) }}</td>
            <td>{{ Format::rupiah($total['total']) }}</td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>
</div>
@endsection
