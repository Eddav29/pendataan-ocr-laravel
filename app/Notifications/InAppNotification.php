<?php

declare(strict_types=1);

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class InAppNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $judul,
        private readonly string $pesan,
        private readonly ?string $tautan,
        private readonly string $jenis,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string|null> */
    public function toDatabase(object $notifiable): array
    {
        return [
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'tautan' => $this->tautan,
            'jenis' => $this->jenis,
        ];
    }

    /** @return array<string, string|null> */
    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
