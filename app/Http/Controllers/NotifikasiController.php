<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\ArsitaService;
use Illuminate\Support\Facades\Auth;

class NotifikasiController extends Controller
{
    /**
     * Ambil data notifikasi sentral user saat ini (untuk polling realtime lonceng & sidebar)
     */
    public function getNotifications()
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json([
                'counts' => [
                    'surat_masuk' => 0,
                    'disposisi_masuk' => 0,
                    'surat_keluar' => 0,
                    'disposisi_keluar' => 0,
                    'persetujuan_acc' => 0,
                    'total' => 0,
                ],
                'unread_count' => 0,
                'data' => [],
            ]);
        }

        $summary = ArsitaService::hitungNotifikasi($user);

        return response()->json([
            'counts' => [
                'surat_masuk' => $summary['surat_masuk'],
                'disposisi_masuk' => $summary['disposisi_masuk'],
                'surat_keluar' => $summary['surat_keluar'],
                'disposisi_keluar' => $summary['disposisi_keluar'],
                'persetujuan_acc' => $summary['persetujuan_acc'] ?? 0,
                'total' => $summary['total'],
            ],
            'unread_count' => $summary['total'],
            'data' => $summary['items'],
        ]);
    }

    /**
     * Tandai notifikasi sebagai sudah dibaca dan arahkan ke URL-nya
     */
    public function readAndRedirect($id)
    {
        $user = Auth::user();
        $notif = Notifikasi::where('id_notifikasi', $id)
            ->where('user_id', $user->id_user)
            ->firstOrFail();

        $notif->update(['is_read' => true]);

        return redirect($notif->url ?: route('dashboard'));
    }

    /**
     * Tandai semua notifikasi sudah dibaca via AJAX
     */
    public function markAllAsRead()
    {
        $user = Auth::user();
        Notifikasi::where('user_id', $user->id_user)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }
}
