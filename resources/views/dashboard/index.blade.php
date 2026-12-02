@extends('layouts.app')

@section('title', 'Dasbor')

@use('App\Support\Format')

@section('content')
<div class="heading">
  <div><div class="eyebrow">RINGKASAN</div><h2>Dasbor</h2><p>Ringkasan pekerja dan penggajian.</p></div>
  <form method="GET" action="{{ route('dashboard') }}">
    <input type="month" name="month" value="{{ $month }}" onchange="this.form.submit()">
  </form>
</div>

<div class="stats">
  <div class="stat"><span>Total Pekerja</span><h3>{{ $activeWorkers }}</h3><span>Pekerja aktif</span></div>
  <div class="stat"><span>Gaji Kotor</span><h3>{{ Format::rupiah($gross) }}</h3><span>Sebelum potongan</span></div>
  <div class="stat"><span>Total Potongan</span><h3>{{ Format::rupiah($totalDeduction) }}</h3><span>Kasbon dan lainnya</span></div>
  <div class="stat"><span>Gaji Bersih</span><h3>{{ Format::rupiah($net) }}</h3><span>Setelah potongan</span></div>
</div>

<div class="columns">
  <div class="panel">
    <div class="panel-head"><div><h3>Rincian Gaji</h3><p>Komposisi gaji periode terpilih</p></div></div>
    <div class="panel-body">
      <div class="donut-row">
        <div class="donut" style="background:conic-gradient(var(--g) 0 {{ $netPct }}%,#eaa36b {{ $netPct }}% {{ $kasPct }}%,#a9c9bd {{ $kasPct }}% 100%)">
          <div class="donut-inner"><strong>{{ Format::rupiah($gross) }}</strong></div>
        </div>
        <div class="legend">
          <div><span><i class="dot" style="background:var(--g)"></i>Gaji Bersih</span><b>{{ Format::rupiah($net) }}</b></div>
          <div><span><i class="dot" style="background:#eaa36b"></i>Kasbon</span><b>{{ Format::rupiah($cashAdvance) }}</b></div>
          <div><span><i class="dot" style="background:#a9c9bd"></i>Potongan lain</span><b>{{ Format::rupiah($deduction) }}</b></div>
        </div>
      </div>
    </div>
  </div>
  <div class="panel">
    <div class="panel-head"><div><h3>Pendapatan dan Potongan</h3><p>Perbandingan penggajian</p></div></div>
    <div class="panel-body">
      <div class="chart">
        @foreach ($bars as $bar)
          <div class="chart-row"><span>{{ $bar['label'] }}</span><div class="track"><div class="fill {{ $bar['class'] }}" style="width:{{ $bar['value'] / $max * 100 }}%"></div></div><b>{{ Format::rupiah($bar['value']) }}</b></div>
        @endforeach
      </div>
      <p class="small-note">
        @if ($gross > 0)
          Potongan sebesar {{ Format::number($totalDeduction / $gross * 100, 1) }}% dari gaji kotor.
        @else
          Belum ada data gaji.
        @endif
      </p>
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h3>Ringkasan Gaji Pekerja</h3>
    <a class="btn soft" href="{{ Route::has('reports.index') ? route('reports.index') : '#' }}">Lihat Laporan</a>
  </div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Nama</th><th>NIK</th><th>Jabatan</th><th>Periode</th><th>Gaji Kotor</th><th>Potongan</th><th>Gaji Bersih</th></tr></thead>
      <tbody>
        @forelse ($topPay as $row)
          <tr>
            <td>{{ $row['worker']->name }}</td>
            <td>{{ $row['worker']->nik ?: '-' }}</td>
            <td>{{ $row['worker']->position }}</td>
            <td>{{ $monthLabel }}</td>
            <td>{{ Format::rupiah($row['gross']) }}</td>
            <td>{{ Format::rupiah($row['cash_advance'] + $row['carry_in'] + $row['deduction']) }}</td>
            <td>{{ Format::rupiah($row['net']) }}</td>
          </tr>
        @empty
          <tr><td class="empty" colspan="7">Belum ada data pekerja.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
