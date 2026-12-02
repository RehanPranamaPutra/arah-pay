@extends('layouts.app')

@section('title', 'Presensi & Lembur')

@section('content')
<div class="heading"><div><div class="eyebrow">PRESENSI & LEMBUR</div><h2>Pratinjau Impor Presensi</h2><p>Periksa data sebelum disimpan. Presensi pekerja pada tanggal yang sama akan ditimpa.</p></div></div>

<div class="stats">
  <div class="stat"><span>Catatan presensi</span><h3>{{ count($parsed['rows']) }}</h3><span>{{ $parsed['workers'] }} pekerja dari {{ $parsed['sheets'] }} lembar</span></div>
  <div class="stat"><span>Akan ditimpa</span><h3>{{ $parsed['existing'] }}</h3><span>Sudah ada di sistem</span></div>
  <div class="stat"><span>Tanggal tanpa jam</span><h3>{{ $parsed['no_hours'] }}</h3><span>Dilewati (libur, MC, dll.)</span></div>
  <div class="stat"><span>Nama tidak terdaftar</span><h3>{{ count($parsed['unknown']) }}</h3><span>Lembarnya dilewati</span></div>
</div>

@if ($parsed['unknown'])
  <div class="notice warn">
    <b>Nama belum ada di Data Pekerja</b> (impor/tambah dulu, lalu impor ulang file ini): {{ implode(', ', $parsed['unknown']) }}
  </div>
@endif

@if ($parsed['warnings'])
  <div class="notice warn">
    <b>Perlu dicek:</b>
    <ul>@foreach ($parsed['warnings'] as $warning)<li>{{ $warning }}</li>@endforeach</ul>
  </div>
@endif

<div class="panel">
  <div class="panel-head">
    <h3>Data yang akan diimpor</h3>
    <div class="toolbar">
      <form method="POST" action="{{ route('attendances.import.cancel') }}">@csrf<button class="btn">Batal</button></form>
      <form method="POST" action="{{ route('attendances.import.confirm') }}">@csrf<button class="btn primary">Simpan Impor</button></form>
    </div>
  </div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Nama</th><th>Tanggal</th><th>Sesi I</th><th>Sesi II</th><th>Lembur</th><th>Keterangan</th><th>Catatan</th></tr></thead>
      <tbody>
        @foreach ($parsed['rows'] as $row)
          <tr>
            <td><b>{{ $row['worker_name'] }}</b></td>
            <td>{{ $row['label'] }}</td>
            <td>{{ $row['session1_in'] ? $row['session1_in'].'–'.$row['session1_out'] : '-' }}</td>
            <td>{{ $row['session2_in'] ? $row['session2_in'].'–'.$row['session2_out'] : '-' }}</td>
            <td>{{ $row['ot_start'] ? $row['ot_start'].'–'.$row['ot_end'] : '-' }}</td>
            <td>{{ $row['work_location'] ?: '-' }}</td>
            <td>{{ $row['note'] ?: '' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
