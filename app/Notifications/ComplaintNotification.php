<?php

namespace App\Notifications;

use App\Models\Complaint;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Throwable;

// FR008: one notification for every complaint event, sent in-app and by email
class ComplaintNotification extends Notification
{
    use Queueable;

    public function __construct(
        public Complaint $complaint,
        public string $subject,
        public string $message,
    ) {
    }

    public static function submitted(Complaint $complaint): self
    {
        return new self($complaint, 'New complaint received',
            "New complaint {$complaint->complaint_code}: {$complaint->title}");
    }

    public static function updated(Complaint $complaint): self
    {
        return new self($complaint, 'Your complaint was updated',
            "Your complaint {$complaint->complaint_code} is now {$complaint->statusLabel()}.");
    }

    public static function assigned(Complaint $complaint): self
    {
        return new self($complaint, 'A complaint was assigned to you',
            "Complaint {$complaint->complaint_code} was assigned to you: {$complaint->title}");
    }

    /**
     * Send to each user separately. A mail server problem is logged and must
     * never stop a complaint from being saved.
     */
    public function sendTo(iterable $users): void
    {
        foreach ($users as $user) {
            try {
                $user->notify(clone $this);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'complaint_id' => $this->complaint->id,
            'subject' => $this->subject,
            'message' => $this->message,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $route = $notifiable->isStaff() ? 'admin.complaints.show' : 'complaints.show';

        return (new MailMessage)
            ->subject($this->subject)
            ->greeting("Hello {$notifiable->name},")
            ->line($this->message)
            ->action('View Complaint', route($route, $this->complaint));
    }
}
