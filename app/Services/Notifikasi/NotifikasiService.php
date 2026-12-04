<?php

declare(strict_types=1);

namespace App\Services\Notifikasi;

use App\Enums\RoleUser;
use App\Enums\StatusAkun;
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
                $data = $notification->data;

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
            ->whereIn('role_user', [RoleUser::KetuaRT, RoleUser::Sekretaris])
            ->where('status_aktif', StatusAkun::Aktif)
            ->get()
            ->each(fn (User $pengelola) => $this->kirim($pengelola, $judul, $pesan, $tautan, $jenis));
    }
}
