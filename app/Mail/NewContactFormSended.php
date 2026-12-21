<?php

namespace App\Mail;

use App\Models\Contact;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewContactFormSended extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Contact $contact)
    {
    }

    public function build(): self
    {
        $fromAddress = config('mail.from.address', 'noreply@reiskenet.com.tr');
        $fromName = config('mail.from.name', config('app.name'));

        $mailable = $this->from($fromAddress, $fromName)
            ->subject(__('admin.NewContactEmailSubject'))
            ->view('emails.notifications.contact_form', ['contact' => $this->contact]);

        if (filter_var($this->contact->email, FILTER_VALIDATE_EMAIL)) {
            $mailable->replyTo($this->contact->email, $this->contact->full_name);
        }

        return $mailable;
    }
}
