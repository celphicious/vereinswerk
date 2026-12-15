<?php

namespace App\Services;

use App\Mail\Newsletter;
use App\Member;
use App\MemberAccessToken;
use App\MemberAuditLog;
use App\Person;
use App\SepaMandate;
use App\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class SepaMandateService
{
    public function creditorId(): string
    {
        return trim((string) (Setting::where('attribut', 'sepa_creditor_id')->value('wert') ?? ''));
    }

    public function creditorName(): string
    {
        return trim((string) (Setting::where('attribut', 'club_name')->value('wert') ?? config('app.name')));
    }

    public function creditorAddress(): string
    {
        $address = Setting::where('attribut', 'club_address')->value('wert');
        $code = Setting::where('attribut', 'club_code')->value('wert');

        return trim(trim((string) $address).' '.trim((string) $code));
    }

    public function nextMandateReference(Member $member): string
    {
        $base = preg_replace('/[^A-Za-z0-9]/', '', (string) ($member->mitgliedsnummer ?: ('M'.$member->id))) ?: ('M'.$member->id);
        $prefix = 'SEPA-'.$base.'-';
        $count = SepaMandate::query()->where('member_id', $member->id)->count() + 1;

        do {
            $ref = $prefix.str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $exists = SepaMandate::query()->where('mandate_reference', $ref)->exists();
            $count++;
        } while ($exists);

        return $ref;
    }

    public function buildMandateText(Member $member, array $data): string
    {
        $creditorId = $this->creditorId();
        $creditorName = $this->creditorName();
        $creditorAddress = $this->creditorAddress();
        $holder = $data['account_holder'] ?? '';
        $iban = $data['iban'] ?? '';
        $bic = $data['bic'] ?? '';
        $ref = $data['mandate_reference'] ?? '(wird bei Erteilung vergeben)';

        return "SEPA-Lastschriftmandat (Wiederkehrende Zahlungen)\n\n"
            ."Ich ermächtige {$creditorName} (Gläubiger-Identifikationsnummer: {$creditorId}), Zahlungen von meinem Konto mittels Lastschrift einzuziehen. Zugleich weise ich mein Kreditinstitut an, die von {$creditorName} auf mein Konto gezogenen Lastschriften einzulösen.\n\n"
            ."Hinweis: Ich kann innerhalb von acht Wochen, beginnend mit dem Belastungsdatum, die Erstattung des belasteten Betrages verlangen. Es gelten dabei die mit meinem Kreditinstitut vereinbarten Bedingungen.\n\n"
            ."Gläubiger: {$creditorName}\n"
            ."Adresse: {$creditorAddress}\n"
            ."Gläubiger-ID: {$creditorId}\n"
            ."Mandatsreferenz: {$ref}\n"
            ."Kontoinhaber: {$holder}\n"
            ."IBAN: {$iban}\n"
            ."BIC: {$bic}\n"
            .'Mitglied: '.($member->display_name ?: ($member->kurzname ?: '#'.$member->id));
    }

    /**
     * OTP anfordern und Payload in Cache legen.
     *
     * @return array{ok: bool, message: string, masked_email?: string}
     */
    public function requestOtp(
        MemberAccessToken $access,
        string $action,
        array $payload,
        string $email
    ): array {
        $email = trim($email);
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'message' => 'Keine gültige E-Mail-Adresse für den OTP-Versand.'];
        }

        if ($action === 'issue' && $this->creditorId() === '') {
            return ['ok' => false, 'message' => 'SEPA Gläubiger-ID ist noch nicht konfiguriert. Bitte die Verwaltung kontaktieren.'];
        }

        $code = (string) random_int(100000, 999999);
        $key = $this->otpCacheKey($access->id, $action);
        Cache::put($key, [
            'code_hash' => hash('sha256', $code),
            'payload' => $payload,
            'email' => $email,
            'attempts' => 0,
        ], now()->addMinutes(15));

        $label = $action === 'revoke' ? 'Widerruf SEPA-Mandat' : 'Erteilung SEPA-Mandat';
        $body = 'Ihr Bestätigungscode für „'.$label.'“ lautet:<br><br><strong style="font-size:1.4em;letter-spacing:0.12em;">'
            .e($code).'</strong><br><br>Der Code ist 15 Minuten gültig. Wenn Sie diese Anfrage nicht gestellt haben, ignorieren Sie diese E-Mail.';

        Mail::to($email)->send(new Newsletter($body, 'Bestätigungscode: '.$label, []));

        return [
            'ok' => true,
            'message' => 'Bestätigungscode wurde an '.$this->maskEmail($email).' gesendet.',
            'masked_email' => $this->maskEmail($email),
        ];
    }

    public function otpCacheKey(int $accessTokenId, string $action): string
    {
        return 'sepa_otp:'.$accessTokenId.':'.$action;
    }

    public function verifyAndConsumeOtp(int $accessTokenId, string $action, string $otp): array
    {
        $key = $this->otpCacheKey($accessTokenId, $action);
        $cached = Cache::get($key);
        if (!$cached || empty($cached['code_hash'])) {
            return ['ok' => false, 'message' => 'Kein gültiger Code vorhanden. Bitte Code erneut anfordern.', 'payload' => null];
        }

        $cached['attempts'] = (int) ($cached['attempts'] ?? 0) + 1;
        if ($cached['attempts'] > 5) {
            Cache::forget($key);

            return ['ok' => false, 'message' => 'Zu viele Fehlversuche. Bitte Code erneut anfordern.', 'payload' => null];
        }
        Cache::put($key, $cached, now()->addMinutes(15));

        if (!hash_equals($cached['code_hash'], hash('sha256', trim($otp)))) {
            return ['ok' => false, 'message' => 'Ungültiger Bestätigungscode.', 'payload' => null];
        }

        Cache::forget($key);

        return ['ok' => true, 'message' => 'OK', 'payload' => $cached['payload'] ?? []];
    }

    public function issueFromSelfService(
        Member $member,
        Person $person,
        MemberAccessToken $access,
        array $payload,
        string $signedName,
        string $ip,
        string $userAgent
    ): SepaMandate {
        $active = SepaMandate::query()
            ->where('member_id', $member->id)
            ->where('status', 'active')
            ->exists();
        if ($active) {
            throw new \RuntimeException('Es besteht bereits ein aktives SEPA-Mandat. Bitte zuerst widerrufen.');
        }

        $ref = $this->nextMandateReference($member);
        $data = array_merge($payload, ['mandate_reference' => $ref]);
        $text = $this->buildMandateText($member, $data);

        $mandate = SepaMandate::create([
            'member_id' => $member->id,
            'person_id' => $person->id,
            'access_token_id' => $access->id,
            'mandate_reference' => $ref,
            'creditor_id' => $this->creditorId(),
            'iban' => $data['iban'] ?? null,
            'bic' => $data['bic'] ?? null,
            'account_holder' => $data['account_holder'] ?? null,
            'signed_on' => now()->toDateString(),
            'signed_name' => $signedName,
            'status' => 'active',
            'valid_from' => now()->toDateString(),
            'source' => 'self_service',
            'mandate_text' => $text,
            'mandate_text_hash' => hash('sha256', $text),
            'consent_ip' => Str::limit($ip, 45, ''),
            'consent_user_agent' => Str::limit($userAgent, 500, ''),
            'otp_verified_at' => now(),
            'notes' => 'Erteilt über Selbstauskunft (OTP + Bestätigung).',
        ]);

        // Stammdaten-IBAN mitziehen
        if (!empty($mandate->iban)) {
            $member->iban = $mandate->iban;
            if (!empty($mandate->bic)) {
                $member->bic = $mandate->bic;
            }
            $member->save();
        }

        MemberAuditLog::record($member->id, 'sepa_mandate_issued_self_service', [
            'mandate_id' => $mandate->id,
            'reference' => $mandate->mandate_reference,
            'person_id' => $person->id,
        ]);

        return $mandate;
    }

    public function revokeFromSelfService(
        SepaMandate $mandate,
        MemberAccessToken $access,
        string $ip,
        string $userAgent
    ): SepaMandate {
        $mandate->status = 'revoked';
        $mandate->revoked_at = now();
        $mandate->revoked_via = 'self_service';
        $mandate->valid_until = now()->toDateString();
        $mandate->consent_ip = Str::limit($ip, 45, '');
        $mandate->consent_user_agent = Str::limit($userAgent, 500, '');
        $mandate->otp_verified_at = now();
        $mandate->access_token_id = $access->id;
        $mandate->save();

        MemberAuditLog::record($mandate->member_id, 'sepa_mandate_revoked_self_service', [
            'mandate_id' => $mandate->id,
            'reference' => $mandate->mandate_reference,
        ]);

        return $mandate;
    }

    public function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
        if ($local === '' || $domain === '') {
            return '***';
        }
        $visible = Str::substr($local, 0, 1);

        return $visible.'***@'.$domain;
    }
}
