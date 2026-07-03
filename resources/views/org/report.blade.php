<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Emolynx — Rapport {{ $orgName }}</title>
    <style>
        body { font-family: Georgia, serif; color: #23281f; max-width: 820px; margin: 0 auto; padding: 48px 28px; }
        h1 { color: #5e7049; margin: 0; }
        .meta { color: #5d6455; font-family: system-ui, sans-serif; margin: 6px 0 28px; font-size: 14px; }
        h2 { font-size: 19px; border-bottom: 1px solid #dde0d5; padding-bottom: 6px; margin-top: 34px; }
        .kpi { font-size: 32px; color: #435231; font-weight: 700; }
        .muted { color: #5d6455; font-family: system-ui, sans-serif; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; font-family: system-ui, sans-serif; font-size: 14px; margin-top: 10px; }
        td, th { text-align: left; padding: 7px 10px; border-bottom: 1px solid #eee; }
        .note { background: #f2f4ee; border-left: 3px solid #5e7049; padding: 12px 16px; font-family: system-ui, sans-serif; font-size: 13px; color: #435231; margin-top: 12px; }
        .actions { font-family: system-ui, sans-serif; font-size: 13px; margin-bottom: 20px; }
        @media print { .actions { display: none; } }
    </style>
</head>
<body>
    <div class="actions"><a href="{{ route('org.report.csv') }}">↓ Export CSV</a> · <a href="javascript:print()">Imprimer / PDF</a></div>
    <h1>Emolynx — Rapport bien-être</h1>
    <p class="meta">
        {{ $orgName }} ·
        @if ($period) période {{ \Illuminate\Support\Carbon::parse($period->period_start)->translatedFormat('F Y') }} @else aucune période calculée @endif
        · <strong>agrégé et anonyme</strong>
    </p>

    @if (! $period)
        <p class="muted">Les agrégats seront disponibles après le premier calcul de période.</p>
    @else
        <h2>Adoption</h2>
        @if ($adoption && ! $adoption->suppressed)
            <div class="kpi">~{{ $adoption->value_rounded }}</div>
            <p class="muted">personnes actives sur la période.</p>
        @else
            <p class="muted">Trop peu de données pour un affichage anonyme.</p>
        @endif

        @if ($sites->isNotEmpty())
            <table>
                <tr><th>Établissement</th><th>Personnes actives</th></tr>
                @foreach ($sites as $s)
                    <tr><td>{{ $s->site }}</td><td>{{ $s->suppressed ? 'données insuffisantes' : '~'.$s->value_rounded }}</td></tr>
                @endforeach
            </table>
        @endif

        <h2>Efficacité ressentie</h2>
        @if ($effectiveness && ! $effectiveness->suppressed)
            <div class="kpi">{{ $effectiveness->mean_before }} → {{ $effectiveness->mean_after }}</div>
            <p class="muted">
                Après une séance, l'intensité ressentie déclarée baisse en moyenne de {{ $effectiveness->delta }} points
                ({{ $effectiveness->pct_better }}% se sentent mieux · {{ $effectiveness->pct_same }}% pareil ·
                {{ $effectiveness->pct_worse }}% moins bien), sur {{ $effectiveness->n_accounts }} personnes.
            </p>
            <p class="note">Signal d'efficacité <strong>ressentie</strong> immédiatement après la séance, auto-déclaré — pas un critère clinique ni une preuve causale.</p>
        @else
            <p class="muted">Trop peu de données pour un affichage anonyme.</p>
        @endif

        <h2>Ce que le collectif exprime</h2>
        @if ($states->isNotEmpty())
            <table>
                <tr><th>État</th><th>Personnes</th></tr>
                @foreach ($states as $st)
                    <tr><td>{{ \Illuminate\Support\Str::ucfirst($st->bucket) }}</td><td>~{{ $st->value_rounded }}</td></tr>
                @endforeach
            </table>
            <p class="note">Signal des <strong>utilisateurs de l'outil</strong>, jamais « l'état de vos équipes ». Aucune donnée individuelle.</p>
        @else
            <p class="muted">Trop peu de données pour un affichage anonyme.</p>
        @endif

        <h2>Méthode &amp; anonymat</h2>
        <p class="muted">Chiffres agrégés à l'échelle de l'organisation, arrondis, publiés uniquement au-dessus d'un seuil d'anonymat. Aucune réponse ni aucun historique individuel n'est accessible.</p>
    @endif
</body>
</html>
