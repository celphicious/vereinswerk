<?php

namespace App\Mail;

use App\MailLog;
use App\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class FinanceApprovalRequest extends Mailable
{
    use Queueable, SerializesModels;

    public MailLog $mailLog;
    public User $submitter;
    public int $recipientCount;

    public function __construct(MailLog $mailLog, User $submitter, int $recipientCount)
    {
        $this->mailLog = $mailLog;
        $this->submitter = $submitter;
        $this->recipientCount = $recipientCount;
    }

    public function build()
    {
        $period = $this->mailLog->billperiod ?: '–';

        $mail = $this->subject('Finanzfreigabe: Rechnungsversand '.$period)
            ->view('emails.finance_approval_request');

        if ($reply = \App\Support\Branding::replyTo()) {
            $mail->replyTo($reply['address'], $reply['name']);
        }

        return $mail;
    }
}
