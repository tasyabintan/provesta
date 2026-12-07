<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login — PROVESTA</title>
    <style>
        body{font-family:system-ui,sans-serif;background:#F5F1DE;color:#162032;min-height:100vh;display:grid;place-items:center;margin:0}
        main{background:white;padding:32px;border-radius:14px;max-width:380px;width:calc(100% - 64px);box-shadow:0 12px 30px #16203219}
        h1{margin-top:0} label{display:block;margin-top:16px;margin-bottom:6px;font-weight:600}
        input{box-sizing:border-box;width:100%;padding:12px;border:1px solid #7C90A0;border-radius:8px;font:inherit}
        button{width:100%;border:0;border-radius:8px;background:#162032;color:white;padding:13px;margin-top:24px;cursor:pointer}
        .error{color:#a12626} small{color:#5D5347}
    </style>
</head>
<body>
    <main>
        <h1>PROVESTA</h1>
        <p>Masuk ke akun yang telah terdaftar.</p>
        @if ($errors->any())
            <p class="error" role="alert">{{ $errors->first() }}</p>
        @endif
        <form method="POST" action="{{ route('login.submit') }}">
            @csrf
            <label for="email">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required>
            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
            <button type="submit">Masuk</button>
        </form>
    </main>
</body>
</html>
