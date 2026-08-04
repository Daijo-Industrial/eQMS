<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PpapSubmissionNotification extends Notification
{
    use Queueable;

    public string $title;
    public string $message;
    public int $ppapPackageId;

    public function __construct(string $title, string $message, int $ppapPackageId)
    {
        $this->title = $title;
        $this->message = $message;
        $this->ppapPackageId = $ppapPackageId;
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
            'ppap_package_id' => $this->ppapPackageId,
            'type' => 'ppap_submission'
        ];
    }
}
