<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

use App\Mail\NewContactFormSended;

class NewContact extends Notification
{
  use Queueable;

  public $contact;
  /**
   * Create a new notification instance.
   *
   * @return void
   */
  public function __construct($contact)
  {
    $this->contact = $contact;
  }

  /**
   * Get the notification's delivery channels.
   *
   * @param  mixed  $notifiable
   * @return array
   */
  public function via($notifiable)
  {
    return $notifiable->getKey() ? ['mail', 'database'] : ['mail'];
  }

  /**
   * Get the mail representation of the notification.
   *
   * @param  mixed  $notifiable
   * @return \Illuminate\Notifications\Messages\MailMessage
   */
  public function toMail($notifiable)
  {
    return (new NewContactFormSended($this->contact))->to($notifiable->email);
  }

  /**
   * Get the array representation of the notification.
   *
   * @param  mixed  $notifiable
   * @return array
   */
  public function toDatabase($notifiable)
  {
    return [
      'contact_id' => $this->contact->id,
      'full_name' => $this->contact->full_name,
      'subject' => $this->contact->subject,
      'get_url' => $this->contact->url,
      'url' => route('contacts.show', $this->contact),
    ];
  }
}
