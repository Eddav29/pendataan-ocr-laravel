<?php

declare(strict_types=1);

namespace App\Services\Notifikasi;

use App\Models\User;
use App\Notifications\InAppNotification;

class NotifikasiService
{
    public function kirim(User $penerima, string $judul, string $pesan, ?string $tautan, string $jenis): void
    {
        $sudahAda = $penerima->unreadNotifications()
            ->where('type', InAppNotification::class)
            ->latest()
            ->limit(100)
            ->get()
            ->contains(function ($notification) use ($jenis, $tautan): bool {
                $data = is_array($notification->data) ? $notification->data : [];

                return ($data['jenis'] ?? null) === $jenis
                    && ($data['tautan'] ?? null) === $tautan;
            });

        if (! $sudahAda) {
            $penerima->notify(new InAppNotification($judul, $pesan, $tautan, $jenis));
        }
    }

    public function kirimKeKetuaRt(string $judul, string $pesan, ?string $tautan, string $jenis): void
    {
        User::query()
            ->where('role_user', 'KetuaRT')
            ->where('status_aktif', 'Aktif')
            ->get()
            ->each(fn (User $ketua) => $this->kirim($ketua, $judul, $pesan, $tautan, $jenis));
    }
}
