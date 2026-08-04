<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ApprovalRequestedNotification extends Notification
{
    use Queueable;

    public string $title;
    public string $message;
    public int $approvalId;

    public function __construct(string $title, string $message, int $approvalId)
    {
        $this->title = $title;
        $this->message = $message;
        $this->approvalId = $approvalId;
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'approval_id' => $this->approvalId,
            'type' => 'approval_requested'
        ];
    }
}
