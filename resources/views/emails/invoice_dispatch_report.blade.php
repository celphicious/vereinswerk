<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <title>{{ $mailSubject }}</title>
</head>
<body style="font-family: sans-serif; font-size: 14px; color: #222;">
    <h2>
        @if(!empty($report['test_mode']))
            Statusbericht (Testmodus)
        @else
            Statusbericht Mailversand
        @endif
    </h2>

    @if(!empty($report['test_mode']))
        <p style="background: #fff3cd; border: 1px solid #ffc107; padding: 10px 12px;">
            <strong>E-Mail-Testmodus aktiv:</strong> Es wurden keine Mails an Personen/Mandanten versendet.
            Dieser Bericht zeigt die geplante Aussendung (Simulation).
        </p>
    @endif

    <p>
        Betreff der Aussendung: <strong>{{ $report['dispatch_subject'] }}</strong><br>
        @if(!empty($report['with_bills']) && !empty($report['billperiod']))
            Beitragsjahr: <strong>{{ $report['billperiod'] }}</strong><br>
        @endif
        Empfänger: <strong>{{ $report['recipient_count'] }}</strong><br>
        @if(!empty($report['with_bills']))
            Angehängte Rechnungen: <strong>{{ $report['bill_count'] }}</strong><br>
        @endif
        Zeitpunkt: <strong>{{ $report['sent_at'] }}</strong>
    </p>

    @if(!empty($report['recipients']))
        <h3>Empfänger</h3>
        <table cellpadding="6" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%;">
            <thead>
                <tr>
                    <th align="left">Name</th>
                    <th align="left">E-Mail</th>
                    <th align="left">Mitglied / Firma</th>
                </tr>
            </thead>
            <tbody>
                @foreach($report['recipients'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['email'] }}</td>
                        <td>{{ $row['member'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if(!empty($report['with_bills']))
        <h3 style="margin-top: 24px;">Rechnungen</h3>
        @if(!empty($report['bills']))
            <table cellpadding="6" cellspacing="0" border="1" style="border-collapse: collapse; width: 100%;">
                <thead>
                    <tr>
                        <th align="left">Mitglied / Firma</th>
                        <th align="left">Rechnungszeichen</th>
                        <th align="left">Link</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($report['bills'] as $row)
                        <tr>
                            <td>{{ $row['member'] }}</td>
                            <td>{{ $row['zeichen'] }}</td>
                            <td><a href="{{ $row['url'] }}" style="color: {{ app(\App\Services\ThemeService::class)->mailColors()['deep'] }};">Rechnung im System öffnen</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p>Es wurden keine Rechnungen angehängt.</p>
        @endif
    @endif

    <p style="margin-top: 24px; color: #666; font-size: 12px;">
        Dieser Bericht enthält keine Anhänge/PDFs. Zum Öffnen der Links ist ein Login im Vereinswerk erforderlich.
    </p>
</body>
</html>
