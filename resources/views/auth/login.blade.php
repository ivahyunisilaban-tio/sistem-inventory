<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Inventory</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f3f6f4;
            font-family: Arial, sans-serif;
        }
        .login-card {
            width: 100%;
            max-width: 420px;
            padding: 36px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,.08);
        }
        h2 { margin: 0 0 8px; color: #198754; }
        p { color: #666; margin-bottom: 25px; }
        label { display: block; margin: 15px 0 7px; }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }
        button {
            width: 100%;
            padding: 12px;
            margin-top: 22px;
            border: 0;
            border-radius: 7px;
            background: #198754;
            color: white;
            font-weight: bold;
            cursor: pointer;
        }
        button:hover { background: #146c43; }
        .error { color: #dc3545; font-size: 14px; }
        .success { color: #198754; font-size: 14px; }
        .remember { margin-top: 14px; font-size: 14px; }
    </style>
</head>
<body>
    <div class="login-card">
        <h2>Sistem Inventory</h2>
        <p>Silakan login untuk melanjutkan.</p>

        @if (session('success'))
            <div class="success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="error">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.process') }}">
            @csrf

            <label for="login">Username atau Email</label>
            <input
                type="text"
                id="login"
                name="login"
                value="{{ old('login') }}"
                placeholder="Masukkan username atau email"
                required
                autofocus
            >

            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="Masukkan password"
                required
            >

            <div class="remember">
                <input type="checkbox" name="remember" value="1" id="remember">
                <label for="remember" style="display:inline">Ingat saya</label>
            </div>

            <button type="submit">Login</button>
        </form>
    </div>
</body>
</html>
