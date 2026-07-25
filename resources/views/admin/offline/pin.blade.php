<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
    <title>Вход — Parfum De Vie</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #eef4f4; min-height: 100vh; display: flex; align-items: center; justify-content: center; }

        .card { background: #fff; border-radius: 24px; padding: 36px 28px 32px; width: 100%; max-width: 360px; margin: 20px; box-shadow: 0 4px 24px rgba(0,0,0,.08); }

        .logo { text-align: center; margin-bottom: 28px; }
        .logo-text { font-size: 18px; font-weight: 700; color: #1c1c1e; letter-spacing: .02em; }
        .logo-sub  { font-size: 13px; color: #8a9a9a; margin-top: 4px; }

        .pin-label { font-size: 14px; color: #8a9a9a; margin-bottom: 10px; text-align: center; }
        .pin-input { width: 100%; padding: 16px; border: 1.5px solid #e5e5ea; border-radius: 14px; font-size: 28px; letter-spacing: 10px; text-align: center; outline: none; -webkit-text-security: disc; color: #1c1c1e; transition: border-color .2s; }
        .pin-input:focus { border-color: #3aaa85; }

        .error { background: #fde8e8; color: #c0392b; border-radius: 10px; padding: 10px 14px; font-size: 13px; text-align: center; margin-bottom: 14px; }

        .btn { display: block; width: 100%; padding: 15px; border: none; border-radius: 14px; background: #1c1c1e; color: #fff; font-size: 16px; font-weight: 600; cursor: pointer; margin-top: 16px; }
        .btn:active { opacity: .85; }
    </style>
</head>
<body>

<div class="card">
    <div class="logo">
        <div class="logo-text">Parfum De Vie</div>
        <div class="logo-sub">Страница самовывоза</div>
    </div>

    @if (session('pin_error'))
        <div class="error">{{ session('pin_error') }}</div>
    @endif

    <form method="POST" action="/admin/offline/pin">
        @csrf
        <div class="pin-label">Введите PIN-код</div>
        <input
            class="pin-input"
            type="tel"
            name="pin"
            maxlength="6"
            placeholder="••••"
            autocomplete="off"
            autofocus
        >
        <button class="btn" type="submit">Войти</button>
    </form>
</div>

</body>
</html>