<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Daftar Akun Baru - BelajarYuk</title>
  <style>
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; font-family: system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; color:#111; background:#fff; display:flex; align-items:center; justify-content:center; padding:24px; }
    .card { width:100%; max-width:440px; border:2px solid #111; border-radius:14px 6px 12px 8px; padding:36px 32px; box-shadow: 4px 4px 0px #111; }
    .brand { font-size:28px; font-weight:900; margin:0 0 4px; }
    .subtitle { margin:0 0 24px; color:#555; font-size:14px; }
    .field { margin-bottom:16px; }
    label { display:block; font-size:13px; font-weight:700; margin-bottom:6px; text-transform:uppercase; letter-spacing:0.5px; }
    input[type="text"], input[type="email"], input[type="password"] { width:100%; font:inherit; font-size:15px; padding:10px 12px; border:2px solid #111; border-radius:8px 4px 8px 5px; outline:none; }
    input[type="text"]:focus, input[type="email"]:focus, input[type="password"]:focus { background:#fffdf0; }
    .error { font-size:13px; color:#c00; margin-top:4px; font-weight:600; }
    .badge-info { display:inline-block; font-size:12px; font-weight:700; background:#f0f0f0; border:1px solid #111; padding:2px 8px; border-radius:6px; margin-bottom:16px; }
    .link { color:#111; text-decoration:underline; font-weight:700; }
    button[type="submit"] { width:100%; font:inherit; font-size:16px; font-weight:700; padding:12px; border:2px solid #111; border-radius:10px 5px 9px 6px; background:#111; color:#fff; cursor:pointer; transition:opacity .15s; margin-top:8px; }
    button[type="submit"]:hover { opacity:.85; }
    .footer { margin-top:20px; font-size:14px; color:#555; text-align:center; }
  </style>
</head>
<body>
  <main class="card">
    <h1 class="brand">BelajarYuk</h1>
    <p class="subtitle">Daftar akun baru siswa untuk mulai belajar</p>

    <div class="badge-info">Peran Akun: Siswa</div>

    <form method="POST" action="{{ route('register') }}" novalidate>
      @csrf

      <div class="field">
        <label for="name">Nama Lengkap</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}"
               placeholder="Contoh: Budi Pratama" required autofocus>
        @error('name')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="field">
        <label for="email">Alamat Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               placeholder="nama@email.com" required>
        @error('email')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="field">
        <label for="password">Kata Sandi</label>
        <input id="password" name="password" type="password"
               placeholder="Minimal 6 karakter" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="field">
        <label for="password_confirmation">Konfirmasi Kata Sandi</label>
        <input id="password_confirmation" name="password_confirmation" type="password"
               placeholder="Ketik ulang kata sandi" required>
      </div>

      <button type="submit">Daftar Akun Sekarang</button>
    </form>

    <p class="footer">Sudah punya akun? <a href="{{ route('login') }}" class="link">Masuk di sini</a></p>
  </main>
</body>
</html>
