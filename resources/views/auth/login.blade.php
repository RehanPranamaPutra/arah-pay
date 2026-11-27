<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login ArahPay</title>
<link rel="stylesheet" href="{{ asset('css/login.css') }}">
</head>
<body>
<div class="card">
    <div class="logo">A</div>
    <h1>ArahPay</h1>

    <p class="subtitle">
        Sistem Laporan Gaji<br>
        PT Arah Energi Indonesia
    </p>

    @if ($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="username">Username</label>
        <input
            type="text"
            id="username"
            name="username"
            value="{{ old('username') }}"
            placeholder="Masukkan username"
            autocomplete="username"
            required
            autofocus
        >

        <label for="password">Sandi</label>
        <input
            type="password"
            id="password"
            name="password"
            placeholder="Masukkan sandi"
            autocomplete="current-password"
            required
        >

        <button type="submit">Masuk ke Dashboard</button>
    </form>

    <div class="footer">
        &copy; {{ now()->year }} ArahPay
    </div>
</div>
</body>
</html>
