<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

class ExportReady extends Notification
{
    use Queueable;

    public function __construct(public string $file, public string $title)
    {
    }

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'title' => $this->title,
            'file'  => $this->file,
            'url'   => URL::temporarySignedRoute('exports.download', now()->addDays(2), [
                'file' => $this->file,
                'user' => $notifiable->id,
            ]),
        ];
    }
}
