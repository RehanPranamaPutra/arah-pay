{{-- Navigasi antar halaman presensi. --}}
<div class="toolbar no-print">
  <a @class(['btn', 'primary' => request()->routeIs('attendances.index', 'attendances.edit')]) href="{{ route('attendances.index') }}">Input Presensi</a>
  <a @class(['btn', 'primary' => request()->routeIs('attendances.bulk')]) href="{{ route('attendances.bulk') }}">Input per Mandor</a>
  <a @class(['btn', 'primary' => request()->routeIs('attendances.daily')]) href="{{ route('attendances.daily') }}">Tabel Harian</a>
  <a @class(['btn', 'primary' => request()->routeIs('attendances.recap')]) href="{{ route('attendances.recap') }}">Rekap Periode</a>
  <a @class(['btn', 'primary' => request()->routeIs('attendances.work-report')]) href="{{ route('attendances.work-report') }}">Laporan Kerja</a>
</div>
