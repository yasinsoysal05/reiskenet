<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminActivityMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<string, string|null>  $rows
     */
    public function __construct(
        public string $mailSubject,
        public string $heading,
        public array $rows,
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
    ) {
    }

    public function build(): self
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject($this->mailSubject)
            ->view('emails.notifications.admin_activity', [
                'heading' => $this->heading,
                'rows' => $this->rows,
                'actionUrl' => $this->actionUrl,
                'actionLabel' => $this->actionLabel ?? __('admin.NewContactEmailOpenAdmin'),
            ]);
    }
}
