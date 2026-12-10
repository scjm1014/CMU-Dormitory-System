<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DormitoryUpdate extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $subject, public string $path)
    {
        $this->afterCommit();
    }

    public static function record(User $recipient, string $subject, string $path): void
    {
        $update = new self($subject, $path);
        $recipient->notifyNow($update, ['database']);
        if (config('dormitory.email_notifications')) {
            $recipient->notify($update);
        }
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->subject)
            ->line('Sign in to CMU Dormitory Services to view this update.')
            ->action('Open dormitory portal', url($this->path));
    }

    public function toDatabase(object $notifiable): array
    {
        return ['subject' => $this->subject, 'path' => $this->path];
    }
}
