<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;

class NotifikasiController extends Controller
{
    public function data()
    {
        $notifikasi = Notifikasi::orderBy('created_at', 'desc')
            ->limit(20)
            ->get()
            ->map(function ($n) {
                return [
                    'id'      => $n->id,
                    'tipe'    => $n->tipe,
                    'pesan'   => $n->pesan,
                    'is_read' => $n->is_read,
                    'waktu'   => $n->created_at?->diffForHumans() ?? '-',
                ];
            });

        $unreadCount = Notifikasi::where('is_read', false)->count();

        return response()->json([
            'notifikasi'   => $notifikasi,
            'unread_count' => $unreadCount,
        ]);
    }

    public function tandaiDibaca($id)
    {
        $notif = Notifikasi::findOrFail($id);
        $notif->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }

    public function tandaiSemuaDibaca()
    {
        Notifikasi::where('is_read', false)->update(['is_read' => true]);

        return response()->json(['success' => true]);
    }
}
