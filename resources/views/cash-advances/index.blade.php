@extends('layouts.app')

@section('title', 'Kasbon')

@use('App\Support\Format')

@section('content')
<div class="heading"><div><div class="eyebrow">PINJAMAN PEKERJA</div><h2>Kasbon</h2><p>Catat kasbon yang diperhitungkan sebagai potongan.</p></div></div>

<div class="panel">
  <div class="panel-head"><h3>Input Kasbon</h3></div>
  <div class="panel-body">
    <form method="POST" action="{{ route('cash-advances.store') }}">
      @csrf
      <div class="formgrid">
        <div class="field"><label>Tanggal *</label><input type="date" name="date" value="{{ old('date', now()->toDateString()) }}" required></div>
        <div class="field"><label>Pekerja *</label>
          <select name="worker_id" required>
            <option value="">Pilih pekerja</option>
            @foreach ($workers as $worker)
              <option value="{{ $worker->id }}" @selected((string) old('worker_id') === (string) $worker->id)>{{ $worker->name }}{{ $worker->nik ? ' — '.$worker->nik : '' }}</option>
            @endforeach
          </select>
        </div>
        <div class="field"><label>Jumlah kasbon (Rp) *</label><input type="number" name="amount" min="1" value="{{ old('amount') }}" required></div>
        <div class="field"><label>Keterangan</label><input name="note" value="{{ old('note') }}"></div>
      </div>
      <div class="actions"><button class="btn primary">Simpan Kasbon</button></div>
    </form>
    <p class="hint">Kasbon dipotong pada gaji bulan tanggal kasbon. Jika kasbon melebihi gaji, sisanya dibawa ke bulan berikutnya.</p>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Riwayat Kasbon</h3></div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Tanggal</th><th>Nama</th><th>Jumlah</th><th>Keterangan</th><th>Aksi</th></tr></thead>
      <tbody>
        @forelse ($items as $item)
          <tr>
            <td>{{ Format::date($item->date) }}</td>
            <td>{{ $item->worker->name }}</td>
            <td>{{ Format::rupiah($item->amount) }}</td>
            <td>{{ $item->note ?: '-' }}</td>
            <td>
              <form method="POST" action="{{ route('cash-advances.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus catatan ini?')">
                @csrf @method('DELETE')
                <button class="btn danger">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td class="empty" colspan="5">Belum ada kasbon.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $items])
</div>
@endsection
