<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Emolynx — {{ $code }}</title>
    <style>
        body { font-family: Georgia, serif; text-align: center; padding: 64px 24px; color: #23281f; background: #f2f4ee; }
        h1 { color: #5e7049; font-size: 40px; margin: 0; letter-spacing: -0.01em; }
        .sub { color: #5d6455; font-size: 18px; margin: 12px 0 28px; font-family: system-ui, sans-serif; }
        .qr { background: #fff; display: inline-block; padding: 24px; border-radius: 14px; box-shadow: 0 1px 0 #dde0d5; }
        .code { font-family: ui-monospace, monospace; font-size: 44px; letter-spacing: 10px; color: #435231; font-weight: 700; margin: 28px 0 8px; }
        .tag { color: #5d6455; font-family: system-ui, sans-serif; max-width: 32ch; margin: 8px auto 0; }
        @media print { body { background: #fff; } .qr { box-shadow: none; } }
    </style>
</head>
<body>
    <h1>Emolynx</h1>
    <p class="sub">Scanne pour accéder à ton espace</p>
    <div class="qr">{!! QrCode::format('svg')->size(260)->margin(1)->generate($deepLink) !!}</div>
    <div class="code">{{ $code }}</div>
    <p class="tag">Gratuit et anonyme — ton employeur ne voit jamais ton usage.</p>
</body>
</html>
