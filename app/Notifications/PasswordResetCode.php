<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetCode extends Notification
{
    private $code;
    private $minutes;

    public function __construct($code, $minutes)
    {
        $this->code = $code;
        $this->minutes = $minutes;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        return (new MailMessage)
            ->subject('Your password reset code')
            ->greeting('Hello ' . $notifiable->first_name . ',')
            ->line('Use this code to reset your password:')
            ->line('**' . $this->code . '**')
            ->line("It expires in {$this->minutes} minutes.")
            ->line('If you did not ask for this, you can ignore this email.');
    }
}
