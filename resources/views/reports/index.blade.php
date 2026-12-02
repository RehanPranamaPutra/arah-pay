@extends('layouts.app')

@section('title', 'Laporan Gaji')

@use('App\Support\Format')
@use('App\Support\Month')

@section('content')
<div class="heading">
  <div><div class="eyebrow">REKAPITULASI</div><h2>Laporan Gaji</h2><p>Rekap gaji berdasarkan periode bulanan.</p></div>
  <form method="GET" action="{{ route('reports.index') }}" class="toolbar no-print">
    <input type="month" name="month" value="{{ Month::key($month) }}" onchange="this.form.submit()">
    <button type="button" class="btn" onclick="window.print()">Cetak / Simpan PDF</button>
    <a class="btn" href="{{ route('reports.export', ['month' => Month::key($month)]) }}">Ekspor CSV</a>
    <a class="btn primary" href="{{ route('reports.excel', ['month' => Month::key($month)]) }}">Ekspor Excel</a>
  </form>
</div>

<div class="stats">
  <div class="stat"><span>Gaji Kotor</span><h3>{{ Format::rupiah($totals['gross']) }}</h3></div>
  <div class="stat"><span>Kasbon</span><h3>{{ Format::rupiah($totals['cash_advance']) }}</h3></div>
  <div class="stat"><span>Potongan Lainnya</span><h3>{{ Format::rupiah($totals['deduction']) }}</h3></div>
  <div class="stat"><span>Gaji Bersih</span><h3>{{ Format::rupiah($totals['net']) }}</h3></div>
</div>

<div class="panel">
  <div class="panel-head"><div><h3>Laporan per Kelompok Mandor</h3><p>Periode {{ Month::label($month) }} · {{ $items->count() }} pekerja</p></div></div>
  <div class="panel-body"><p class="small-note">Total kelompok merupakan jumlah gaji mandor dan anggota setelah potongan masing-masing.</p></div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Nama / Kelompok</th><th>NIK</th><th>Jabatan</th><th>Hari Hadir</th><th>Jam Lembur</th><th>Gaji Kotor</th><th>Potongan</th><th>Gaji Bersih</th></tr></thead>
      <tbody>
        @forelse ($groups as $group)
          <tr class="group-head"><td colspan="8">Kelompok Mandor: {{ $group['label'] }} · {{ $group['rows']->count() }} pekerja</td></tr>
          @foreach ($group['rows'] as $i)
            <tr>
              <td style="padding-left:25px">{{ $i['worker']->isForeman() ? '★' : '↳' }} {{ $i['worker']->name }}</td>
              <td>{{ $i['worker']->nik ?: '-' }}</td>
              <td>{{ $i['worker']->position }}</td>
              <td>{{ $i['days_present'] }}</td>
              <td>{{ Format::hours($i['ot_hours']) }}</td>
              <td>{{ Format::rupiah($i['gross']) }}</td>
              <td>{{ Format::rupiah($i['cash_advance'] + $i['carry_in'] + $i['deduction']) }}</td>
              <td><b>{{ Format::rupiah($i['net']) }}</b></td>
            </tr>
          @endforeach
          <tr class="group-head">
            <td colspan="5">TOTAL KELOMPOK</td>
            <td>{{ Format::rupiah($group['totals']['gross']) }}</td>
            <td>{{ Format::rupiah($group['totals']['cash_advance'] + $group['totals']['deduction']) }}</td>
            <td class="group-total">{{ Format::rupiah($group['totals']['net']) }}</td>
          </tr>
        @empty
          <tr><td class="empty" colspan="8">Belum ada data.</td></tr>
        @endforelse
      </tbody>
      @if ($groups->isNotEmpty())
        <tfoot>
          <tr class="grand-total">
            <td colspan="5">TOTAL</td>
            <td>{{ Format::rupiah($totals['gross']) }}</td>
            <td>{{ Format::rupiah($totals['cash_advance'] + $totals['deduction']) }}</td>
            <td>{{ Format::rupiah($totals['net']) }}</td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>
</div>
@endsection
