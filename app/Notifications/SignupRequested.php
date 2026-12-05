<?php

namespace App\Notifications;

use App\Http\Controllers\SignupController;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;


/** To the admins: someone asked to join, with a link to approve or decline. */
class SignupRequested extends Notification
{
    use Queueable;

    public function __construct(public readonly User $user) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Ibid: {$this->user->email} asked to join")
            ->line("{$this->user->email} asked to join Ibid.")
            ->action('Approve or decline', SignupController::signed('signups.review', $this->user))
            ->line('Approving sends them a login link. Pending requests are also listed at '.route('signups.index').'.');
    }
}
