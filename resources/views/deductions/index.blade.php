@extends('layouts.app')

@section('title', 'Potongan Lainnya')

@use('App\Support\Format')

@section('content')
<div class="heading"><div><div class="eyebrow">POTONGAN GAJI</div><h2>Potongan Lainnya</h2><p>Catat potongan selain kasbon.</p></div></div>

<div class="panel">
  <div class="panel-head"><h3>Input Potongan</h3></div>
  <div class="panel-body">
    <form method="POST" action="{{ route('deductions.store') }}">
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
        <div class="field"><label>Jenis potongan *</label><input name="type" list="deduction-types" value="{{ old('type') }}" required></div>
        <div class="field"><label>Jumlah potongan (Rp) *</label><input type="number" name="amount" min="1" value="{{ old('amount') }}" required></div>
        <div class="field"><label>Keterangan</label><input name="note" value="{{ old('note') }}"></div>
      </div>
      <datalist id="deduction-types">
        @foreach ($types as $type)<option value="{{ $type }}">@endforeach
      </datalist>
      <div class="actions"><button class="btn primary">Simpan Potongan</button></div>
    </form>
  </div>
</div>

<div class="panel">
  <div class="panel-head"><h3>Riwayat Potongan</h3></div>
  <div class="tablewrap">
    <table>
      <thead><tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th><th>Aksi</th></tr></thead>
      <tbody>
        @forelse ($items as $item)
          <tr>
            <td>{{ Format::date($item->date) }}</td>
            <td>{{ $item->worker->name }}</td>
            <td>{{ $item->type }}</td>
            <td>{{ $item->note ?: '-' }}</td>
            <td>{{ Format::rupiah($item->amount) }}</td>
            <td>
              <form method="POST" action="{{ route('deductions.destroy', $item) }}" class="inline" onsubmit="return confirm('Hapus catatan ini?')">
                @csrf @method('DELETE')
                <button class="btn danger">Hapus</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td class="empty" colspan="6">Belum ada potongan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.pagination', ['paginator' => $items])
</div>
@endsection
