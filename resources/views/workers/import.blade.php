@extends('layouts.app')

@section('title', 'Data Pekerja')

@use('App\Support\Format')

@section('content')
<div class="heading"><div><div class="eyebrow">DATA MASTER</div><h2>Pratinjau Impor</h2><p>Periksa data sebelum disimpan. NIK yang sudah ada akan diperbarui.</p></div></div>

<div class="stats">
  <div class="stat"><span>Baris di file</span><h3>{{ $parsed['total'] }}</h3></div>
  <div class="stat"><span>Data valid</span><h3>{{ count($parsed['rows']) }}</h3></div>
  <div class="stat"><span>Dilewati</span><h3>{{ $parsed['skipped'] }}</h3><span>Judul kelompok, baris rekap, atau data ganda</span></div>
</div>

<div class="panel">
  <div class="panel-head">
    <h3>Data yang akan diimpor</h3>
    <div class="toolbar">
      <form method="POST" action="{{ route('workers.import.cancel') }}">@csrf<button class="btn">Batal</button></form>
      <form method="POST" action="{{ route('workers.import.confirm') }}">@csrf<button class="btn primary">Simpan Impor</button></form>
    </div>
  </div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>No</th><th>Nama</th><th>NIK</th><th>Alamat</th><th>Jabatan</th><th>Gaji Harian</th><th>Nama Mandor</th><th>Status</th></tr></thead>
      <tbody>
        @foreach ($parsed['rows'] as $row)
          <tr>
            <td>{{ $loop->iteration }}</td>
            <td><b>{{ $row['name'] }}</b></td>
            <td>{{ $row['nik'] ?: '-' }}</td>
            <td>{{ $row['address'] ?: '-' }}</td>
            <td>{{ $row['position'] ?: '-' }}</td>
            <td>{{ $row['daily_wage'] !== null ? Format::rupiah($row['daily_wage']) : '-' }}</td>
            <td>{{ $row['foreman_name'] ?: '-' }}</td>
            <td>{{ $row['status'] === 'active' ? 'Aktif' : 'Nonaktif' }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
