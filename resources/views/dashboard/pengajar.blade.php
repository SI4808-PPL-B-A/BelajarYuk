<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Pengajar - BelajarYuk</title>
  <style>
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; font-family: system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; color:#111; background:#f9f9f9; display:flex; align-items:center; justify-content:center; }
    .card { background:#fff; border:2px solid #111; border-radius:14px 6px 12px 8px; padding:40px 36px; max-width:480px; width:100%; text-align:center; }
    h1 { margin:0 0 8px; font-size:26px; }
    p { color:#555; margin:0 0 28px; }
    form button { font:inherit; font-size:15px; font-weight:700; padding:10px 24px; border:2px solid #111; border-radius:8px; background:#111; color:#fff; cursor:pointer; }
  </style>
</head>
<body>
  <div class="card">
    <h1>👋 Halo, {{ auth()->user()->name }}!</h1>
    <p>Selamat datang di dashboard <strong>Pengajar</strong> BelajarYuk.</p>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit">Keluar</button>
    </form>
  </div>
</body>
</html>

