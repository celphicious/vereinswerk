<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InvoiceDispatchReport extends Mailable
{
    use Queueable, SerializesModels;

    public string $mailSubject;
    public array $report;

    public function __construct(string $subject, array $report)
    {
        $this->mailSubject = $subject;
        $this->report = $report;
    }

    public function build()
    {
        $mail = $this->subject($this->mailSubject)
            ->view('emails.invoice_dispatch_report');

        if ($reply = \App\Support\Branding::replyTo()) {
            $mail->replyTo($reply['address'], $reply['name']);
        }

        return $mail;
    }
}
