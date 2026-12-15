<?php

namespace App\Services;

use App\Mail\Newsletter;
use App\MailTemplate;
use App\Member;
use App\MemberAccessToken;
use App\MemberAuditLog;
use App\MemberTask;
use App\Person;
use App\Support\MailPlaceholders;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MemberLifecycleService
{
    public const TEMPLATE_WELCOME = 'Willkommen';

    public const TEMPLATE_EXIT = 'Austritt';

    /**
     * Willkommensmail an Hauptkontakt (+ optional Rechnungsempfänger mit eigenem Link).
     */
    public function sendWelcomeMail(Member $member, bool $force = false): bool
    {
        if (!$force && $member->welcome_mail_sent_at) {
            return false;
        }

        $sent = $this->sendLifecycleMail($member, self::TEMPLATE_WELCOME, true);
        if ($sent) {
            $member->welcome_mail_sent_at = now();
            $member->save();
            MemberAuditLog::record($member->id, 'welcome_mail_sent');
        }

        return $sent;
    }

    /**
     * Austrittsmail an Hauptkontakt (+ Rechnungsempfänger).
     */
    public function sendExitMail(Member $member, bool $force = false): bool
    {
        if (!$force && $member->exit_mail_sent_at) {
            return false;
        }

        $sent = $this->sendLifecycleMail($member, self::TEMPLATE_EXIT, false);
        if ($sent) {
            $member->exit_mail_sent_at = now();
            $member->save();
            MemberAuditLog::record($member->id, 'exit_mail_sent');
        }

        return $sent;
    }

    /**
     * Nach Admin-Bestätigung: Status auf ausgeschieden setzen + Austrittsmail.
     */
    public function confirmCancellation(Member $member): void
    {
        $before = $member->status;
        $member->status = 'b';
        if (empty($member->kuendigung)) {
            $member->kuendigung = now()->endOfYear()->startOfDay();
        }
        $member->save();

        MemberAuditLog::record($member->id, 'cancellation_confirmed', [
            'from' => $before,
            'to' => 'b',
            'kuendigung' => optional($member->kuendigung)->format('Y-m-d'),
        ]);

        $this->sendExitMail($member);

        // Offene Kündigungs-Aufgaben schließen
        MemberTask::query()
            ->where('member_id', $member->id)
            ->where('status', MemberTask::STATUS_OPEN)
            ->where(function ($q) {
                $q->where('type', 'cancellation')
                    ->orWhere('source_key', 'like', 'cancel:%');
            })
            ->get()
            ->each(fn (MemberTask $task) => $task->resolve(MemberTask::STATUS_DONE));
    }

    /**
     * Selbstauskunfts-Links per Mail an Hauptkontakt und Rechnungsempfänger.
     *
     * @return array{sent: int, skipped: int}
     */
    public function sendSelfServiceLinks(Member $member): array
    {
        $persons = $member->persons()
            ->whereIn('type', ['f', 'b', 'e'])
            ->get()
            ->unique('id');

        $sent = 0;
        $skipped = 0;

        foreach ($persons as $person) {
            $email = trim((string) $person->email);
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;
                continue;
            }

            [$token, $plain] = MemberAccessToken::issue($member->id, $person->id, 30, auth()->id());
            $url = $token->url($plain);
            $subject = 'Ihre Stammdaten einsehen / aktualisieren';
            $body = '<p>Sehr geehrte/r '.e(trim(($person->anrede ?? '').' '.($person->vorname ?? '').' '.($person->nachname ?? ''))).',</p>'
                .'<p>über den folgenden persönlichen Link können Sie die Stammdaten von '
                .e($member->display_name ?: $member->kurzname)
                .' einsehen und Änderungen zur Prüfung einreichen:</p>'
                .'<p><a href="'.e($url).'">'.e($url).'</a></p>'
                .'<p>Der Link ist 30 Tage gültig und nur für Sie bestimmt.</p>'
                .'<p>Mit freundlichen Grüßen<br>Ihr Vereinsteam</p>';

            try {
                Mail::to($email)->send(new Newsletter($body, $subject, []));
                $sent++;
            } catch (Throwable $e) {
                Log::warning('Selbstauskunfts-Link Mail fehlgeschlagen: '.$e->getMessage());
                $skipped++;
            }
        }

        if ($sent > 0) {
            MemberAuditLog::record($member->id, 'self_service_links_sent', [
                'sent' => $sent,
                'skipped' => $skipped,
            ]);
        }

        return compact('sent', 'skipped');
    }

    /**
     * Aufgaben für fällige Kündigungen (Status noch gekündigt → bitte auf ausgeschieden bestätigen).
     */
    public function createDueCancellationTasks(): int
    {
        $created = 0;
        $due = Member::query()
            ->where('status', 'a')
            ->whereNotNull('kuendigung')
            ->whereDate('kuendigung', '<=', now())
            ->get();

        foreach ($due as $member) {
            $key = 'cancel:confirm:'.$member->id.':'.optional($member->kuendigung)->format('Y-m-d');
            $before = MemberTask::query()->where('source_key', $key)->exists();
            MemberTask::upsertSystem(
                $key,
                'Kündigung fällig – Status bestätigen',
                $member->id,
                'Kündigungsdatum '.optional($member->kuendigung)->format('d.m.Y')
                    .' ist erreicht. Bitte Status auf „ausgeschieden“ bestätigen (Austrittsmail wird automatisch versendet).',
                optional($member->kuendigung)->toDateString(),
                ['check' => 'cancellation_confirm', 'action' => 'confirm_cancellation'],
                'cancellation'
            );
            if (!$before) {
                $created++;
            }
        }

        return $created;
    }

    private function sendLifecycleMail(Member $member, string $templateName, bool $withSelfServiceLink): bool
    {
        $template = MailTemplate::query()->with('clubDocuments')->where('name', $templateName)->first();
        if (!$template) {
            Log::warning('Lifecycle-Mailvorlage fehlt: '.$templateName);

            return false;
        }

        $recipients = $member->persons()
            ->whereIn('type', ['f', 'b', 'e'])
            ->get()
            ->filter(fn (Person $p) => filter_var(trim((string) $p->email), FILTER_VALIDATE_EMAIL))
            ->unique('id');

        if ($recipients->isEmpty()) {
            return false;
        }

        $any = false;
        foreach ($recipients as $person) {
            $subject = MailPlaceholders::applyDispatchForRecipient($template->subject, $person, $member);
            $body = MailPlaceholders::applyDispatchForRecipient($template->renderedBody(), $person, $member);
            $body = $this->applyKuendigungPlaceholder($body, $member);

            if ($withSelfServiceLink) {
                [$token, $plain] = MemberAccessToken::issue($member->id, $person->id, 30, auth()->id());
                $url = $token->url($plain);
                if (stripos($body, '{{selbstauskunft_url}}') !== false) {
                    $body = str_ireplace('{{selbstauskunft_url}}', e($url), $body);
                } else {
                    $body .= '<p style="margin-top:24px;">Stammdaten einsehen/ändern:<br><a href="'.e($url).'">'.$url.'</a></p>';
                }
            } else {
                $body = str_ireplace('{{selbstauskunft_url}}', '', $body);
            }

            try {
                Mail::to($person->email)->send(new Newsletter($body, $subject, $template->attachmentFiles()));
                $any = true;
            } catch (Throwable $e) {
                Log::warning('Lifecycle-Mail an '.$person->email.' fehlgeschlagen: '.$e->getMessage());
            }
        }

        return $any;
    }

    private function applyKuendigungPlaceholder(string $text, Member $member): string
    {
        $date = $member->kuendigung
            ? $member->kuendigung->format('d.m.Y')
            : '';

        return str_ireplace('{{kuendigung}}', $date, $text);
    }
}
