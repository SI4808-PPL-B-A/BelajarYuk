<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk - BelajarYuk</title>
  <style>
    * { box-sizing: border-box; }
    body { margin:0; min-height:100vh; font-family: system-ui,-apple-system,"Segoe UI",Roboto,Helvetica,Arial,sans-serif; color:#111; background:#fff; display:flex; align-items:center; justify-content:center; padding:24px; }
    .card { width:100%; max-width:420px; border:2px solid #111; border-radius:14px 6px 12px 8px; padding:36px 32px; }
    .brand { font-size:28px; font-weight:700; margin:0 0 4px; }
    .subtitle { margin:0 0 28px; color:#555; font-size:15px; }
    .field { margin-bottom:18px; }
    label { display:block; font-size:14px; font-weight:700; margin-bottom:6px; }
    input[type="email"], input[type="password"] { width:100%; font:inherit; font-size:16px; padding:10px 12px; border:2px solid #111; border-radius:8px 4px 8px 5px; outline:none; }
    input[type="email"]:focus, input[type="password"]:focus { border-color:#555; }
    .error { font-size:13px; color:#c00; margin-top:6px; }
    .row { display:flex; justify-content:space-between; align-items:center; font-size:14px; margin-bottom:24px; }
    .row label { font-weight:400; margin:0; display:flex; gap:6px; align-items:center; cursor:pointer; }
    .link { color:#111; text-decoration:underline; }
    button[type="submit"] { width:100%; font:inherit; font-size:16px; font-weight:700; padding:12px; border:2px solid #111; border-radius:10px 5px 9px 6px; background:#111; color:#fff; cursor:pointer; transition:opacity .15s; }
    button[type="submit"]:hover { opacity:.85; }
    .divider { display:flex; align-items:center; gap:10px; margin:20px 0; color:#888; font-size:13px; }
    .divider::before, .divider::after { content:''; flex:1; height:1px; background:#ddd; }
    .google-btn { display:flex; align-items:center; justify-content:center; gap:10px; padding:12px; border:2px solid #111; border-radius:10px 5px 9px 6px; color:#111; text-decoration:none; font-weight:700; font-size:16px; transition:background .15s; }
    .google-btn:hover { background:#f5f5f5; }
    .google-icon { width:20px; height:20px; }
    .alert { border:2px dashed #111; border-radius:8px; padding:10px 12px; font-size:14px; margin-bottom:18px; }
    .footer { margin-top:24px; font-size:14px; color:#555; text-align:center; }
  </style>
</head>
<body>
  <main class="card">
    <h1 class="brand">BelajarYuk</h1>
    <p class="subtitle">Masuk untuk melanjutkan ke dashboard</p>

    @if (session('status'))
      <div class="alert">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}" novalidate>
      @csrf

      <div class="field">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}"
               autocomplete="username" placeholder="nama@email.com" required>
        @error('email')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="field">
        <label for="password">Kata sandi</label>
        <input id="password" name="password" type="password"
               autocomplete="current-password" placeholder="Masukkan kata sandi" required>
        @error('password')<div class="error">{{ $message }}</div>@enderror
      </div>

      <div class="row">
        <label>
          <input type="checkbox" name="remember" value="1" style="width:auto"> Ingat saya
        </label>
        <a class="link" href="#">Lupa kata sandi?</a>
      </div>

      <button type="submit">Masuk</button>
    </form>

    <div class="divider">atau</div>

    <a href="{{ route('google.redirect') }}" class="google-btn">
      <svg class="google-icon" viewBox="0 0 48 48" xmlns="http://www.w3.org/2000/svg">
        <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
        <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
        <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
        <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
        <path fill="none" d="M0 0h48v48H0z"/>
      </svg>
      Masuk dengan Google
    </a>

    <p class="footer">Belum punya akun? <a href="{{ route('register') }}" class="link">Daftar sekarang</a></p>
  </main>
</body>
</html>

