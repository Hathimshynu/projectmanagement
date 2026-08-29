<?php

namespace App\Notifications;

use App\Models\Invitation;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Invitation $invitation,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $company = $this->invitation->company;
        $inviter = $this->invitation->inviter;

        $acceptUrl = config('app.url', 'http://localhost:8000')
            .'/accept-invitation?token='.$this->invitation->token;

        return (new MailMessage)
            ->subject("You've been invited to join {$company->name}")
            ->greeting("You're invited!")
            ->line("{$inviter->name} has invited you to join **{$company->name}** as a **{$this->invitation->role}**.")
            ->line("If you already have an account, you'll be added to the company automatically. If not, you'll need to register first.")
            ->action('Accept Invitation', $acceptUrl)
            ->line('This invitation will expire in 7 days.')
            ->line('If you did not expect this invitation, you can safely ignore this email.');
    }
}
