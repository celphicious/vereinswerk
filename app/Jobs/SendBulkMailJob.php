<?php

namespace App\Jobs;

use App\Bill;
use App\BillAuditLog;
use App\Events\MailUpdated;
use App\Mail\InvoiceDispatchReport;
use App\Mail\Newsletter;
use App\MailLog;
use App\Member;
use App\MemberAccessToken;
use App\Person;
use App\Support\MailDispatchSettings;
use App\Support\MailPlaceholders;
use App\Support\MailReportSettings;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Versendet eine zuvor angelegte Serienmail (MailLog) im Hintergrund über die Queue.
 */
class SendBulkMailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 240;

    public $tries = 1;

    private int $mailLogId;

    private array $personIds;

    private array $selectedMemberIds;

    private string $subjectTemplate;

    private string $bodyTemplate;

    private ?string $billperiod;

    private bool $withBills;

    private bool $withSelfServiceLink;

    private int $authorId;

    private int $offset;

    public function __construct(
        int $mailLogId,
        array $personIds,
        array $selectedMemberIds,
        string $subjectTemplate,
        string $bodyTemplate,
        ?string $billperiod,
        bool $withBills,
        bool $withSelfServiceLink,
        int $authorId,
        int $offset = 0
    ) {
        $this->mailLogId = $mailLogId;
        $this->personIds = $personIds;
        $this->selectedMemberIds = $selectedMemberIds;
        $this->subjectTemplate = $subjectTemplate;
        $this->bodyTemplate = $bodyTemplate;
        $this->billperiod = $billperiod;
        $this->withBills = $withBills;
        $this->withSelfServiceLink = $withSelfServiceLink;
        $this->authorId = $authorId;
        $this->offset = $offset;
    }

    public function handle()
    {
        $mail = MailLog::find($this->mailLogId);
        if (!$mail) {
            return;
        }

        if ($this->offset === 0) {
            $mail->status = 'running';
            $mail->started_at = Carbon::now();
            $mail->save();
        } elseif (!in_array($mail->status, ['queued', 'running'], true)) {
            return;
        }

        $testMode = MailReportSettings::testModeEnabled();
        $total = count($this->personIds);
        $batchEnabled = MailDispatchSettings::batchEnabled();
        $batchSize = $batchEnabled ? MailDispatchSettings::batchSize() : $total;
        $hourlyLimit = MailDispatchSettings::hourlyLimit();
        $batchSize = max(1, $batchSize);

        if ($testMode) {
            $batchSize = $total;
        }

        $attachmentFolder = 'attachments/user'.$this->authorId;
        $mailAttachmentFolder = 'attachments/mail'.$this->mailLogId.'/all';
        if ($testMode) {
            $sharedFiles = [];
        } else {
            $mailFiles = Storage::disk('local')->files($mailAttachmentFolder);
            $sharedFiles = !empty($mailFiles)
                ? $mailFiles
                : Storage::disk('local')->files($attachmentFolder.'/all');
        }

        $chunk = array_slice($this->personIds, $this->offset, $batchSize);
        $sent = $mail->sent_count;
        $failed = $mail->fail_count;
        $batchStartedAt = microtime(true);

        foreach ($chunk as $personId) {
            $mailr = Person::find($personId);
            if (!$mailr) {
                $failed++;
                $sent++;
                continue;
            }
            $member = $mailr->member;

            if ($testMode) {
                $sent++;
                $mail->sent_count = $sent;
                $mail->fail_count = $failed;
                $mail->save();
                event(new MailUpdated($total, $sent, $mail->id, 'running'));
                continue;
            }

            $personalfiles = $sharedFiles;

            if ($this->withBills && $member && $member->isBillable()) {
                $bill = Bill::where('beitragsjahr', $this->billperiod)->where('memberID', $member->id)->whereIn('rechnungstyp', ['a', 'b', 'c'])->first();
                if (!empty($bill)) {
                    $personalfiles[] = 'invoices/'.$bill->filePath;
                    $mail->bills()->attach($bill->id);
                    if ($bill->final != 1) {
                        $bill->final = 1;
                        $bill->save();
                        BillAuditLog::record($bill->id, 'finalized', ['reason' => 'dispatch_with_invoice']);
                    }
                }
            }

            try {
                $personalizedSubject = MailPlaceholders::applyDispatchForRecipient($this->subjectTemplate, $mailr, $member);
                $personalizedBody = MailPlaceholders::applyDispatchForRecipient($this->bodyTemplate, $mailr, $member);
                $personalizedBody = $this->applySelfServiceLink($personalizedBody, $mailr, $member);
                Mail::to($mailr->email)->send(new Newsletter($personalizedBody, $personalizedSubject, $personalfiles));
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Mailversand an '.$mailr->email.' fehlgeschlagen: '.$e->getMessage());
            }

            $sent++;

            $mail->sent_count = $sent;
            $mail->fail_count = $failed;
            $mail->save();

            event(new MailUpdated($total, $sent, $mail->id, 'running'));
        }

        $nextOffset = $this->offset + count($chunk);

        if ($nextOffset < $total) {
            $delaySeconds = 0;
            if ($batchEnabled && $hourlyLimit > 0) {
                $secondsPerBatch = 3600 * count($chunk) / $hourlyLimit;
                $elapsed = microtime(true) - $batchStartedAt;
                $delaySeconds = max(0, (int) ceil($secondsPerBatch - $elapsed));
            }

            self::dispatch(
                $this->mailLogId,
                $this->personIds,
                $this->selectedMemberIds,
                $this->subjectTemplate,
                $this->bodyTemplate,
                $this->billperiod,
                $this->withBills,
                $this->withSelfServiceLink,
                $this->authorId,
                $nextOffset
            )->delay(now()->addSeconds($delaySeconds));

            return;
        }

        $this->finalize($mail, $total, $attachmentFolder, $testMode);
    }

    private function applySelfServiceLink(string $body, Person $person, ?Member $member): string
    {
        if (!$this->withSelfServiceLink || !$member) {
            return str_ireplace('{{selbstauskunft_url}}', '', $body);
        }

        [$token, $plain] = MemberAccessToken::issue($member->id, $person->id, 30, $this->authorId);
        $url = $token->url($plain);

        if (stripos($body, '{{selbstauskunft_url}}') !== false) {
            return str_ireplace('{{selbstauskunft_url}}', e($url), $body);
        }

        return $body.'<p style="margin-top:24px;">Ihre Stammdaten einsehen und Änderungen vorschlagen:<br><a href="'.e($url).'">'.$url.'</a></p>';
    }

    private function finalize(MailLog $mail, int $total, string $attachmentFolder, bool $testMode): void
    {
        if (MailReportSettings::shouldSendReport($this->withBills)) {
            $this->sendStatusReport($total, $testMode);
        }

        $mail->status = 'completed';
        $mail->completed_at = Carbon::now();
        if ($testMode) {
            $mail->error = 'Testmodus: Versand nur simuliert (keine Empfänger-Mails).';
        }
        $mail->save();

        event(new MailUpdated($total, $mail->sent_count, $mail->id, 'completed'));

        if (!$testMode) {
            Storage::deleteDirectory($attachmentFolder);
        }
    }

    private function sendStatusReport(int $total, bool $testMode): void
    {
        $reportRecipients = MailReportSettings::recipients();
        if ($reportRecipients->count() === 0) {
            return;
        }

        $report = $this->buildReportData($total, $testMode);
        $prefix = $testMode ? 'Statusbericht (Testmodus)' : 'Statusbericht';
        $kind = $this->withBills ? 'Rechnungsversand' : 'Mailversand';
        $reportSubject = $prefix.' '.$kind.': '.$this->subjectTemplate;

        foreach ($reportRecipients as $reportRecipient) {
            try {
                Mail::to($reportRecipient->email)->send(new InvoiceDispatchReport($reportSubject, $report));
            } catch (Throwable $e) {
                Log::warning('Statusbericht Mailversand fehlgeschlagen: '.$e->getMessage());
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(int $total, bool $testMode): array
    {
        $recipients = [];
        $dispatchedBills = [];
        $seenBillIds = [];

        foreach ($this->personIds as $personId) {
            $person = Person::find($personId);
            if (!$person) {
                continue;
            }
            $member = $person->member;
            $memberLabel = $member
                ? ($member->display_name ?: ($member->kurzname ?: ('Mitglied #'.$member->id)))
                : '';

            $recipients[] = [
                'name' => trim(($person->vorname ?? '').' '.($person->nachname ?? '')) ?: ($person->email ?? ''),
                'email' => (string) ($person->email ?? ''),
                'member' => $memberLabel,
            ];

            if ($this->withBills && $member && $member->isBillable()) {
                $bill = Bill::where('beitragsjahr', $this->billperiod)
                    ->where('memberID', $member->id)
                    ->whereIn('rechnungstyp', ['a', 'b', 'c'])
                    ->first();
                if (!empty($bill) && !isset($seenBillIds[$bill->id])) {
                    $seenBillIds[$bill->id] = true;
                    $dispatchedBills[] = [
                        'member' => $memberLabel,
                        'zeichen' => $bill->rechnungszeichen,
                        'url' => url('/editBill/'.$bill->id),
                    ];
                }
            }
        }

        return [
            'dispatch_subject' => $this->subjectTemplate,
            'billperiod' => $this->billperiod,
            'recipient_count' => $total,
            'bill_count' => count($dispatchedBills),
            'sent_at' => Carbon::now()->format('d.m.Y H:i'),
            'with_bills' => $this->withBills,
            'test_mode' => $testMode,
            'recipients' => $recipients,
            'bills' => $dispatchedBills,
        ];
    }

    public function failed(Throwable $exception)
    {
        $mail = MailLog::find($this->mailLogId);
        if ($mail) {
            $mail->status = 'failed';
            $mail->error = $exception->getMessage();
            $mail->completed_at = Carbon::now();
            $mail->save();
            event(new MailUpdated($mail->total_count ?: 0, $mail->sent_count ?: 0, $mail->id, 'failed'));
        }
    }
}
