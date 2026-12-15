<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>Finanzfreigabe</title>
</head>
<body style="font-family: sans-serif; font-size: 14px; color: #222;">
    <h2>Rechnungsversand zur Finanzfreigabe</h2>

    <p>
        <strong>{{ $submitter->name }}</strong> hat einen Rechnungsversand zur Prüfung eingereicht.
    </p>

    <p>
        Betreff: <strong>{{ $mailLog->betreff }}</strong><br>
        Beitragsjahr: <strong>{{ $mailLog->billperiod ?: '–' }}</strong><br>
        Empfänger: <strong>{{ $recipientCount }}</strong>
    </p>

    <p>
        Bitte die Mail und die einzelnen Beitragsrechnungen prüfen und freigeben:
    </p>

    <p>
        <a href="{{ route('showMail', $mailLog->id) }}" style="color: {{ app(\App\Services\ThemeService::class)->mailColors()['deep'] }};">Zur Prüfung im Vereinswerk öffnen</a>
    </p>
</body>
</html>
