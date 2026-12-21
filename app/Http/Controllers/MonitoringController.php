<?php

namespace App\Http\Controllers;

use App\Models\KategoriTagihan;
use App\Models\Tagihan;
use App\Models\Vendor;
use Illuminate\Http\Request;

class MonitoringController extends Controller
{
    public function index(Request $request)
    {
        $total          = Tagihan::count();
        $sudahDibayar   = Tagihan::where('status', 'paid')->count();
        $belumDibayar   = Tagihan::whereIn('status', ['upcoming', 'overdue', 'draft'])->count();
        $akanJatuhTempo = Tagihan::where('status', 'upcoming')->count();
        $terlambat      = Tagihan::where('status', 'overdue')->count();

        $query = Tagihan::with(['kategori', 'vendor', 'reminders']);

        if ($request->filled('search')) {
            $keyword = '%' . strtolower(trim($request->search)) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(nomor_invoice) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(nama_tagihan) LIKE ?', [$keyword])
                    ->orWhereRaw("LOWER(COALESCE(nama_vendor, '')) LIKE ?", [$keyword]);
            });
        }

        if ($request->filled('nama_vendor')) {
            $namaLower = strtolower(trim($request->nama_vendor));
            $vendor = Vendor::whereRaw('LOWER(nama_vendor) = ?', [$namaLower])->first();

            $query->where(function ($q) use ($vendor, $namaLower) {
                if ($vendor) {
                    $q->where('vendor_id', $vendor->id)
                        ->orWhereRaw("LOWER(COALESCE(nama_vendor, '')) = ?", [$namaLower]);
                } else {
                    $q->whereRaw("LOWER(COALESCE(nama_vendor, '')) = ?", [$namaLower]);
                }
            });
        }

        if ($request->filled('kategori_id')) {
            $query->where('kategori_id', $request->kategori_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tagihans = $query->orderBy('tanggal_jatuh_tempo', 'asc')->get();

        $vendors = Vendor::whereNotNull('nama_vendor')
            ->where('nama_vendor', '!=', '')
            ->orderBy('nama_vendor')
            ->pluck('nama_vendor')
            ->merge(
                Tagihan::whereNotNull('nama_vendor')
                    ->where('nama_vendor', '!=', '')
                    ->pluck('nama_vendor')
            )
            ->map(fn ($v) => trim($v))
            ->unique(fn ($v) => strtolower($v))
            ->sort()
            ->values();

        $kategoris = KategoriTagihan::orderBy('nama_kategori')->get();

        return view('monitoring.index', compact(
            'total',
            'sudahDibayar',
            'belumDibayar',
            'akanJatuhTempo',
            'terlambat',
            'tagihans',
            'vendors',
            'kategoris'
        ));
    }
}
