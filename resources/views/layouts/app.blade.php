@php
    // Menu sama seperti prototipe. Route yang belum dibuat diarahkan ke '#'.
    $menu = [
        ['route' => 'dashboard', 'icon' => '▦', 'label' => 'Dasbor'],
        ['route' => 'workers.index', 'icon' => '♙', 'label' => 'Data Pekerja'],
        ['route' => 'attendances.index', 'icon' => '◷', 'label' => 'Presensi & Lembur'],
        ['route' => 'cash-advances.index', 'icon' => '↗', 'label' => 'Kasbon'],
        ['route' => 'deductions.index', 'icon' => '−', 'label' => 'Potongan Lainnya'],
        ['route' => 'payroll.index', 'icon' => '▤', 'label' => 'Penggajian'],
        ['route' => 'reports.index', 'icon' => '▧', 'label' => 'Laporan Gaji'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ArahPay | @yield('title', 'Sistem Penggajian')</title>
<link rel="stylesheet" href="{{ asset('css/arahpay.css') }}">
@stack('styles')
</head>
<body>
<aside class="sidebar">
  <div class="brand"><div class="logo">A</div><div><b>PT Arah Energi</b><small>ArahPay</small></div></div>
  <div class="menu-label">MENU UTAMA</div>
  <nav class="nav">
    @foreach ($menu as $item)
      @php
        $exists = Route::has($item['route']);
        $prefix = \Illuminate\Support\Str::beforeLast($item['route'], '.');
        $active = $exists && (request()->routeIs($item['route']) || ($prefix !== $item['route'] && request()->routeIs($prefix.'.*')));
      @endphp
      <a href="{{ $exists ? route($item['route']) : '#' }}" @class(['active' => $active])><span class="nav-icon">{{ $item['icon'] }}</span><span class="nav-text">{{ $item['label'] }}</span></a>
    @endforeach
  </nav>
  <div class="side-note"><b>Informasi</b><br>Sistem penggajian pekerja PT Arah Energi Indonesia.</div>
</aside>
<main>
<header class="topbar">
  <h1>@yield('title', 'Dasbor')</h1>
  <div class="topbar-right">
    <span>Administrasi · ArahPay</span>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="btn" type="submit">Keluar</button>
    </form>
  </div>
</header>
<div class="content">
  @if (session('success'))
    <div class="notice">{{ session('success') }}</div>
  @endif
  @if ($errors->any())
    <div class="notice error">
      @foreach ($errors->all() as $error)
        {{ $error }}<br>
      @endforeach
    </div>
  @endif

  @yield('content')

  <footer>© {{ now()->year }} PT Arah Energi Indonesia · ArahPay</footer>
</div>
</main>
@stack('scripts')
</body>
</html>
