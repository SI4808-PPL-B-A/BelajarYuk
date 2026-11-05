<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard Admin - BelajarYuk</title>
  <style>
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; font-family: system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; color:#111; background:#fff; display:flex; align-items:center; justify-content:center; }
    .wrap { text-align:center; }
    h1 { font-size:24px; margin-bottom:8px; }
    p { color:#555; margin-bottom:24px; }
    a { color:#111; }
  </style>
</head>
<body>
  <div class="wrap">
    <h1>Dashboard Admin</h1>
    <p>Selamat datang, {{ auth()->user()->name }}.</p>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button type="submit">Logout</button>
    </form>
  </div>
</body>
</html>

