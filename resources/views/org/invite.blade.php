<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Emolynx — Activer mon accès</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #f2f4ee; color: #23281f; display: grid; place-items: center; min-height: 100vh; margin: 0; }
        .card { background: #fff; border: 1px solid #dde0d5; border-radius: 14px; padding: 32px; width: min(92vw, 400px); }
        h1 { font-family: Georgia, serif; color: #5e7049; margin: 0 0 4px; }
        p.sub { color: #5d6455; margin: 0 0 20px; font-size: 14px; }
        label { display: block; font-size: 13px; color: #435231; margin: 14px 0 4px; }
        input { width: 100%; box-sizing: border-box; padding: 10px 12px; border: 1px solid #dde0d5; border-radius: 8px; font-size: 15px; }
        button { margin-top: 22px; width: 100%; padding: 11px; background: #5e7049; color: #fff; border: 0; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .err { color: #b0432f; font-size: 13px; margin-top: 6px; }
    </style>
</head>
<body>
    <form class="card" method="POST" action="{{ route('org.invite.accept', $token) }}">
        @csrf
        <h1>Bienvenue</h1>
        <p class="sub">Active la console de <strong>{{ $email }}</strong>.</p>

        <label for="name">Ton nom</label>
        <input id="name" name="name" value="{{ old('name') }}" required autofocus>

        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" required>

        <label for="password_confirmation">Confirme le mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required>

        @error('password')<div class="err">{{ $message }}</div>@enderror
        @error('name')<div class="err">{{ $message }}</div>@enderror

        <button type="submit">Activer mon accès</button>
    </form>
</body>
</html>
