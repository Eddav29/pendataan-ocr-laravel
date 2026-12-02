<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifikasi.index', [
            'notifikasi' => $request->user()
                ->notifications()
                ->latest()
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function baca(Request $request, string $notifikasi): RedirectResponse
    {
        $item = $request->user()
            ->notifications()
            ->whereKey($notifikasi)
            ->firstOrFail();

        if ($item->read_at === null) {
            $item->markAsRead();
        }

        $tautan = $item->data['tautan'] ?? null;

        return is_string($tautan) && str_starts_with($tautan, '/')
            ? redirect()->to($tautan)
            : redirect()->route('notifikasi.index');
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('status', 'Semua notifikasi telah ditandai dibaca.');
    }
}
