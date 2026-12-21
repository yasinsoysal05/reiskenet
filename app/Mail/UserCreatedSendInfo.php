<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class UserCreatedSendInfo extends Mailable
{
    use Queueable, SerializesModels;

    public $data;
    public $plain;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct($data, $plaintext)
    {
        $this->data = $data;
        $this->plain = $plaintext;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject(config('app.name').' yönetim paneli — yeni kullanıcı')
            ->view('emails.users.new_user');
    }
}
