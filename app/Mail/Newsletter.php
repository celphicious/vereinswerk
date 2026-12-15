<?php

namespace App\Mail;

use App\Services\MailLayoutService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class Newsletter extends Mailable
{
    use Queueable, SerializesModels;

    public $mailContent = 'Testinhalt Lorem ipsum dolor sit amet.';
    public $subject = 'Newsletter';
    public $files;

    public function __construct($mailContent, $subject, $files)
    {
        $this->mailContent = $mailContent;
        $this->subject = $subject;
        $this->files = $files;
    }

    public function build()
    {
        $layout = app(MailLayoutService::class);
        $html = $layout->compose((string) $this->mailContent);

        $email = $this->subject($this->subject)
            ->html($html)
            ->withSymfonyMessage(fn ($message) => $layout->embedLocalImages($message));

        if ($reply = \App\Support\Branding::replyTo()) {
            $email->replyTo($reply['address'], $reply['name']);
        }

        if (!empty($this->files)) {
            foreach ($this->files as $location) {
                if (is_array($location)) {
                    $email->attachFromStorage($location['path'], $location['name'] ?? null, [], 'local');
                } else {
                    $email->attachFromStorage($location);
                }
            }
        }

        return $email;
    }
}
