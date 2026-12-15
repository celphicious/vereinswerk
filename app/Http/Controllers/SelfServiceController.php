<?php

namespace App\Http\Controllers;

use App\ClubDocument;
use App\MemberAccessToken;
use App\MemberAuditLog;
use App\MemberChangeRequest;
use App\MemberTask;
use App\SepaMandate;
use App\Services\SepaMandateService;
use App\Support\SepaIbanSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SelfServiceController extends Controller
{
    public const CONTACT_TYPES = [
        'f' => 'Hauptkontakt',
        'b' => 'Rechnungskontakt',
        'c' => 'Regulierer',
        'a' => 'Mailempfänger',
    ];

    public function show(string $token, SepaMandateService $sepa)
    {
        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            return response()->view('pages.selfServiceInvalid', [], 403);
        }

        $member = $access->member()->with('persons')->firstOrFail();
        $person = $access->person;
        $publicDocs = ClubDocument::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->orderBy('category')
            ->get();

        $activeMandate = SepaMandate::query()
            ->where('member_id', $member->id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        $issuePending = Cache::has($sepa->otpCacheKey($access->id, 'issue'));
        $revokePending = Cache::has($sepa->otpCacheKey($access->id, 'revoke'));

        $contacts = [
            'f' => $member->persons->firstWhere('type', 'f'),
            'b' => $member->persons->firstWhere('type', 'b'),
            'c' => $member->persons->firstWhere('type', 'c'),
            'a' => $member->persons->where('type', 'a')->values(),
        ];
        if ($contacts['a']->isEmpty()) {
            $contacts['a'] = collect([null]);
        }

        return view('pages.selfService', [
            'token' => $token,
            'member' => $member,
            'person' => $person,
            'contacts' => $contacts,
            'contactTypes' => self::CONTACT_TYPES,
            'publicDocs' => $publicDocs,
            'pending' => MemberChangeRequest::query()
                ->where('member_id', $member->id)
                ->where('status', MemberChangeRequest::STATUS_PENDING)
                ->latest()
                ->first(),
            'activeMandate' => $activeMandate,
            'sepaCreditorId' => $sepa->creditorId(),
            'sepaCreditorName' => $sepa->creditorName(),
            'sepaCreditorAddress' => $sepa->creditorAddress(),
            'sepaMandatePreview' => $sepa->buildMandateText($member, [
                'account_holder' => old('sepa_account_holder', $member->display_name),
                'iban' => old('sepa_iban', $member->iban),
                'bic' => old('sepa_bic', $member->bic),
            ]),
            'issueOtpPending' => $issuePending,
            'revokeOtpPending' => $revokePending,
        ]);
    }

    public function store(Request $request, string $token)
    {
        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            return response()->view('pages.selfServiceInvalid', [], 403);
        }

        $data = $request->validate([
            'firma' => ['nullable', 'string', 'max:255'],
            'strasse' => ['nullable', 'string', 'max:255'],
            'plz' => ['nullable', 'string', 'max:20'],
            'ort' => ['nullable', 'string', 'max:255'],
            'webseite' => ['nullable', 'string', 'max:255'],
            'hrnummer' => ['nullable', 'string', 'max:255'],
            'ustidnr' => ['nullable', 'string', 'max:255'],
            'bank' => ['nullable', 'string', 'max:255'],
            'iban' => ['nullable', 'string', 'max:64'],
            'bic' => ['nullable', 'string', 'max:64'],
            'newsletter_opt_out' => ['nullable', 'boolean'],
            'contacts' => ['nullable', 'array'],
            'contacts.f' => ['nullable', 'array'],
            'contacts.b' => ['nullable', 'array'],
            'contacts.c' => ['nullable', 'array'],
            'contacts.a' => ['nullable', 'array'],
            'contacts.*.id' => ['nullable', 'integer'],
            'contacts.*.anrede' => ['nullable', 'string', 'max:20'],
            'contacts.*.titel' => ['nullable', 'string', 'max:100'],
            'contacts.*.vorname' => ['nullable', 'string', 'max:255'],
            'contacts.*.nachname' => ['nullable', 'string', 'max:255'],
            'contacts.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.*.tel' => ['nullable', 'string', 'max:100'],
            'contacts.*.mobil' => ['nullable', 'string', 'max:100'],
            'contacts.*.funktion' => ['nullable', 'string', 'max:255'],
            'contacts.*.strasse' => ['nullable', 'string', 'max:255'],
            'contacts.*.plz' => ['nullable', 'string', 'max:20'],
            'contacts.*.ort' => ['nullable', 'string', 'max:255'],
            'contacts.a.*.id' => ['nullable', 'integer'],
            'contacts.a.*.anrede' => ['nullable', 'string', 'max:20'],
            'contacts.a.*.titel' => ['nullable', 'string', 'max:100'],
            'contacts.a.*.vorname' => ['nullable', 'string', 'max:255'],
            'contacts.a.*.nachname' => ['nullable', 'string', 'max:255'],
            'contacts.a.*.email' => ['nullable', 'email', 'max:255'],
            'contacts.a.*.tel' => ['nullable', 'string', 'max:100'],
            'contacts.a.*.mobil' => ['nullable', 'string', 'max:100'],
            'contacts.a.*.funktion' => ['nullable', 'string', 'max:255'],
            'contacts.a.*.strasse' => ['nullable', 'string', 'max:255'],
            'contacts.a.*.plz' => ['nullable', 'string', 'max:20'],
            'contacts.a.*.ort' => ['nullable', 'string', 'max:255'],
        ]);

        $payload = [
            'member' => [
                'firma' => $access->member->isPerson() ? null : ($data['firma'] ?? null),
                'strasse' => $data['strasse'] ?? null,
                'plz' => $data['plz'] ?? null,
                'ort' => $data['ort'] ?? null,
                'webseite' => $data['webseite'] ?? null,
                'hrnummer' => $data['hrnummer'] ?? null,
                'ustidnr' => $data['ustidnr'] ?? null,
                'bank' => $data['bank'] ?? null,
                'iban' => $data['iban'] ?? null,
                'bic' => $data['bic'] ?? null,
                'newsletter_opt_out' => $request->boolean('newsletter_opt_out'),
            ],
            'contacts' => $this->normalizeContactsPayload($data['contacts'] ?? []),
        ];

        $existing = MemberChangeRequest::query()
            ->where('member_id', $access->member_id)
            ->where('status', MemberChangeRequest::STATUS_PENDING)
            ->latest()
            ->first();

        $task = MemberTask::upsertSystem(
            'selfservice:pending:'.$access->member_id,
            'Stammdatenänderung freigeben',
            $access->member_id,
            'Über das Selbstauskunfts-Portal eingereichte Änderungen prüfen und übernehmen.',
            now()->toDateString(),
            ['change_request' => true],
            'self_service',
            true
        );

        if ($existing) {
            $existing->payload = $payload;
            $existing->person_id = $access->person_id;
            $existing->access_token_id = $access->id;
            $existing->task_id = $task->id;
            $existing->save();
            $change = $existing;
        } else {
            $change = MemberChangeRequest::create([
                'member_id' => $access->member_id,
                'person_id' => $access->person_id,
                'access_token_id' => $access->id,
                'task_id' => $task->id,
                'status' => MemberChangeRequest::STATUS_PENDING,
                'payload' => $payload,
            ]);
        }

        MemberAuditLog::record($access->member_id, 'self_service_submitted', [
            'change_request_id' => $change->id,
            'person_id' => $access->person_id,
        ]);

        return redirect()
            ->route('selfService.show', ['token' => $token])
            ->with('success', 'Änderungen eingereicht. Die Verwaltung prüft sie vor der Übernahme.');
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array<string, mixed>
     */
    protected function normalizeContactsPayload(array $raw): array
    {
        $out = [];
        foreach (['f', 'b', 'c'] as $type) {
            if (!isset($raw[$type]) || !is_array($raw[$type])) {
                continue;
            }
            $row = $this->sanitizeContactRow($raw[$type]);
            if ($row !== null) {
                $out[$type] = $row;
            }
        }

        $mailRows = [];
        foreach (($raw['a'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $clean = $this->sanitizeContactRow($row);
            if ($clean !== null) {
                $mailRows[] = $clean;
            }
        }
        if ($mailRows !== []) {
            $out['a'] = $mailRows;
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>|null
     */
    protected function sanitizeContactRow(array $row): ?array
    {
        $fields = ['anrede', 'titel', 'vorname', 'nachname', 'email', 'tel', 'mobil', 'funktion', 'strasse', 'plz', 'ort'];
        $clean = [
            'id' => isset($row['id']) && $row['id'] !== '' ? (int) $row['id'] : null,
        ];
        $hasContent = false;
        foreach ($fields as $field) {
            $value = isset($row[$field]) ? trim((string) $row[$field]) : '';
            $clean[$field] = $value !== '' ? $value : null;
            if ($clean[$field] !== null) {
                $hasContent = true;
            }
        }

        if (!$hasContent && empty($clean['id'])) {
            return null;
        }

        return $clean;
    }

    public function requestSepaIssueOtp(Request $request, string $token, SepaMandateService $sepa)
    {
        if ($redirect = $this->sepaDisabledRedirect($token)) {
            return $redirect;
        }

        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            return response()->view('pages.selfServiceInvalid', [], 403);
        }

        $hasActive = SepaMandate::query()
            ->where('member_id', $access->member_id)
            ->where('status', 'active')
            ->exists();
        if ($hasActive) {
            return redirect()
                ->route('selfService.show', ['token' => $token])
                ->with('error', 'Es besteht bereits ein aktives Mandat. Bitte zuerst widerrufen.');
        }

        $data = $request->validate([
            'sepa_iban' => ['required', 'string', 'max:50'],
            'sepa_bic' => ['nullable', 'string', 'max:20'],
            'sepa_account_holder' => ['required', 'string', 'max:255'],
            'sepa_accept' => ['accepted'],
            'sepa_signed_name' => ['required', 'string', 'min:3', 'max:255'],
        ], [
            'sepa_accept.accepted' => 'Bitte bestätigen Sie die Mandatserteilung.',
        ]);

        $member = $access->member;
        $person = $access->person;
        $email = $person->email ?? '';

        $payload = [
            'iban' => preg_replace('/\s+/', '', strtoupper($data['sepa_iban'])),
            'bic' => $data['sepa_bic'] ?? null,
            'account_holder' => $data['sepa_account_holder'],
            'signed_name' => $data['sepa_signed_name'],
        ];

        $result = $sepa->requestOtp($access, 'issue', $payload, $email);

        return redirect()
            ->route('selfService.show', ['token' => $token])
            ->with($result['ok'] ? 'success' : 'error', $result['message'])
            ->with('sepa_step', $result['ok'] ? 'issue_confirm' : null)
            ->withInput($result['ok'] ? [] : $request->except(['sepa_accept']));
    }

    public function confirmSepaIssue(Request $request, string $token, SepaMandateService $sepa)
    {
        if ($redirect = $this->sepaDisabledRedirect($token)) {
            return $redirect;
        }

        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            return response()->view('pages.selfServiceInvalid', [], 403);
        }

        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $verified = $sepa->verifyAndConsumeOtp($access->id, 'issue', $data['otp']);
        if (!$verified['ok']) {
            return redirect()
                ->route('selfService.show', ['token' => $token])
                ->with('error', $verified['message'])
                ->with('sepa_step', 'issue_confirm');
        }

        try {
            $payload = $verified['payload'] ?? [];
            $mandate = $sepa->issueFromSelfService(
                $access->member,
                $access->person,
                $access,
                $payload,
                (string) ($payload['signed_name'] ?? ''),
                (string) $request->ip(),
                (string) $request->userAgent()
            );
        } catch (\Throwable $e) {
            return redirect()
                ->route('selfService.show', ['token' => $token])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('selfService.show', ['token' => $token])
            ->with('success', 'SEPA-Mandat '.$mandate->mandate_reference.' ist aktiv erteilt.');
    }

    public function requestSepaRevokeOtp(Request $request, string $token, SepaMandateService $sepa)
    {
        if ($redirect = $this->sepaDisabledRedirect($token)) {
            return $redirect;
        }

        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            return response()->view('pages.selfServiceInvalid', [], 403);
        }

        $request->validate([
            'sepa_revoke_accept' => ['accepted'],
        ], [
            'sepa_revoke_accept.accepted' => 'Bitte bestätigen Sie den Widerruf.',
        ]);

        $mandate = SepaMandate::query()
            ->where('member_id', $access->member_id)
            ->where('status', 'active')
            ->orderByDesc('id')
            ->first();

        if (!$mandate) {
            return redirect()->route('selfService.show', ['token' => $token])->with('error', 'Kein aktives Mandat vorhanden.');
        }

        $result = $sepa->requestOtp($access, 'revoke', [
            'mandate_id' => $mandate->id,
        ], $access->person->email ?? '');

        return redirect()
            ->route('selfService.show', ['token' => $token])
            ->with($result['ok'] ? 'success' : 'error', $result['message'])
            ->with('sepa_step', $result['ok'] ? 'revoke_confirm' : null);
    }

    public function confirmSepaRevoke(Request $request, string $token, SepaMandateService $sepa)
    {
        if ($redirect = $this->sepaDisabledRedirect($token)) {
            return $redirect;
        }

        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            return response()->view('pages.selfServiceInvalid', [], 403);
        }

        $data = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $verified = $sepa->verifyAndConsumeOtp($access->id, 'revoke', $data['otp']);
        if (!$verified['ok']) {
            return redirect()
                ->route('selfService.show', ['token' => $token])
                ->with('error', $verified['message'])
                ->with('sepa_step', 'revoke_confirm');
        }

        $mandateId = (int) (($verified['payload']['mandate_id'] ?? 0));
        $mandate = SepaMandate::query()
            ->where('id', $mandateId)
            ->where('member_id', $access->member_id)
            ->where('status', 'active')
            ->first();

        if (!$mandate) {
            return redirect()->route('selfService.show', ['token' => $token])->with('error', 'Mandat nicht mehr aktiv.');
        }

        $sepa->revokeFromSelfService($mandate, $access, (string) $request->ip(), (string) $request->userAgent());

        return redirect()
            ->route('selfService.show', ['token' => $token])
            ->with('success', 'SEPA-Mandat '.$mandate->mandate_reference.' wurde widerrufen.');
    }

    private function sepaDisabledRedirect(string $token)
    {
        if (SepaIbanSettings::checksEnabled()) {
            return null;
        }

        return redirect()
            ->route('selfService.show', ['token' => $token])
            ->with('error', 'SEPA-Mandate sind derzeit deaktiviert.');
    }

    public function downloadPublicDocument(string $token, int $id)
    {
        $access = MemberAccessToken::findValidByPlain($token);
        if (!$access) {
            abort(403);
        }

        $doc = ClubDocument::query()
            ->where('id', $id)
            ->where('is_active', true)
            ->where('is_public', true)
            ->firstOrFail();

        abort_unless($doc->existsOnDisk(), 404);

        return response()->download($doc->absolutePath(), $doc->original_name ?: $doc->title);
    }
}
