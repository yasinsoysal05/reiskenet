<?php

namespace App\Notifications;

use App\Mail\AdminActivityMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminActivityAlert extends Notification
{
    use Queueable;

    /**
     * @param  array<string, string|null>  $rows
     * @param  array<string, mixed>  $database
     */
    public function __construct(
        public string $subject,
        public string $heading,
        public array $rows,
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public array $database = [],
    ) {
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getKey() ? ['mail', 'database'] : ['mail'];
    }

    public function toMail(object $notifiable): AdminActivityMail
    {
        return (new AdminActivityMail(
            $this->subject,
            $this->heading,
            $this->rows,
            $this->actionUrl,
            $this->actionLabel,
        ))->to($notifiable->email);
    }

    public function toArray(object $notifiable): array
    {
        return array_merge([
            'subject' => $this->subject,
            'heading' => $this->heading,
            'url' => $this->actionUrl,
        ], $this->database);
    }
}
