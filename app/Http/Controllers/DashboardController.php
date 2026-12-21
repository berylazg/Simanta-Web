<?php

namespace App\Http\Controllers;

use App\Models\AktivitasLog;
use App\Models\Reminder;
use App\Models\Tagihan;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $totalTagihan     = Tagihan::count();
        $belumDibayar     = Tagihan::whereIn('status', ['upcoming', 'overdue', 'draft'])->count();
        $terlambat        = Tagihan::where('status', 'overdue')->count();
        $lunas            = Tagihan::where('status', 'paid')->count();
        $reminderTerkirim = Reminder::where('status_kirim', 'terkirim')->count();

        $jatuhTempoMingguIni = Tagihan::whereIn('status', ['upcoming', 'overdue'])
            ->whereBetween('tanggal_jatuh_tempo', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek(),
            ])->count();

        $totalNilaiTagihan = Tagihan::whereIn('status', ['upcoming', 'overdue', 'draft'])
            ->sum('nominal');

        $tagihanPenting = Tagihan::with(['kategori', 'vendor', 'reminders'])
            ->whereIn('status', ['upcoming', 'overdue'])
            ->orderByRaw("CASE WHEN status = 'overdue' THEN 0 ELSE 1 END")
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->limit(10)
            ->get();

        $aktivitasTerbaru = AktivitasLog::orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        $bulanList = [];
        for ($i = 5; $i >= 0; $i--) {
            $bulan = Carbon::now()->startOfMonth()->subMonthsNoOverflow($i);
            $bulanList[] = [
                'label'  => $bulan->translatedFormat('M Y'),
                'paid'   => Tagihan::where('status', 'paid')
                    ->whereYear('tanggal_jatuh_tempo', $bulan->year)
                    ->whereMonth('tanggal_jatuh_tempo', $bulan->month)
                    ->sum('nominal'),
                'unpaid' => Tagihan::whereIn('status', ['upcoming', 'overdue'])
                    ->whereYear('tanggal_jatuh_tempo', $bulan->year)
                    ->whereMonth('tanggal_jatuh_tempo', $bulan->month)
                    ->sum('nominal'),
            ];
        }

        $statusDistribusi = [
            'paid'     => $lunas,
            'upcoming' => Tagihan::where('status', 'upcoming')->count(),
            'overdue'  => $terlambat,
            'draft'    => Tagihan::where('status', 'draft')->count(),
        ];

        return view('dashboard', compact(
            'totalTagihan',
            'belumDibayar',
            'terlambat',
            'lunas',
            'reminderTerkirim',
            'jatuhTempoMingguIni',
            'totalNilaiTagihan',
            'tagihanPenting',
            'aktivitasTerbaru',
            'bulanList',
            'statusDistribusi'
        ));
    }
}
