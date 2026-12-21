<?php

namespace App\Http\Controllers;

use App\Models\KategoriTagihan;
use App\Models\Tagihan;
use App\Models\Vendor;
use Carbon\Carbon;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    public function index(Request $request)
    {
        $kategoris = KategoriTagihan::orderBy('nama_kategori')->get();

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

        $vendorId = null;
        $vendorLower = null;
        if ($request->filled('nama_vendor')) {
            $vendorLower = strtolower(trim($request->nama_vendor));
            $vendor = Vendor::whereRaw('LOWER(nama_vendor) = ?', [$vendorLower])->first();
            $vendorId = $vendor?->id;
        }

        $applyVendorFilter = function ($q) use ($vendorId, $vendorLower) {
            if (!$vendorLower) {
                return;
            }
            $q->where(function ($sub) use ($vendorId, $vendorLower) {
                if ($vendorId) {
                    $sub->where('vendor_id', $vendorId)
                        ->orWhereRaw("LOWER(COALESCE(nama_vendor, '')) = ?", [$vendorLower]);
                } else {
                    $sub->whereRaw("LOWER(COALESCE(nama_vendor, '')) = ?", [$vendorLower]);
                }
            });
        };

        $query = Tagihan::query();
        if ($request->filled('bulan'))       $query->whereMonth('tanggal_jatuh_tempo', $request->bulan);
        if ($request->filled('tahun'))       $query->whereYear('tanggal_jatuh_tempo', $request->tahun);
        if ($vendorLower)                    $applyVendorFilter($query);
        if ($request->filled('kategori_id')) $query->where('kategori_id', $request->kategori_id);

        $tagihans = $query->with(['kategori', 'vendor'])->get();

        $totalTagihan     = $tagihans->count();
        $sudahDibayar     = $tagihans->where('status', 'paid')->count();
        $belumDibayar     = $tagihans->whereIn('status', ['upcoming', 'overdue', 'draft'])->count();
        $terlambat        = $tagihans->where('status', 'overdue')->count();
        $totalPengeluaran = $tagihans->where('status', 'paid')->sum('nominal');
        $tagihanTerbesar  = $tagihans->max('nominal') ?? 0;

        $bulanList = [];
        for ($i = 5; $i >= 0; $i--) {
            $b = Carbon::now()->startOfMonth()->subMonthsNoOverflow($i);
            $q = Tagihan::query();

            if ($vendorLower)                    $applyVendorFilter($q);
            if ($request->filled('kategori_id')) $q->where('kategori_id', $request->kategori_id);

            $bulanList[] = [
                'label'  => $b->format("M 'y"),
                'paid'   => (clone $q)->where('status', 'paid')
                    ->whereYear('tanggal_jatuh_tempo', $b->year)
                    ->whereMonth('tanggal_jatuh_tempo', $b->month)
                    ->sum('nominal'),
                'unpaid' => (clone $q)->whereIn('status', ['upcoming', 'overdue'])
                    ->whereYear('tanggal_jatuh_tempo', $b->year)
                    ->whereMonth('tanggal_jatuh_tempo', $b->month)
                    ->sum('nominal'),
            ];
        }

        $trenList = $bulanList;

        $perKategori = KategoriTagihan::when($request->filled('kategori_id'), function ($q) use ($request) {
                $q->where('id', $request->kategori_id);
            })
            ->withSum([
                'tagihans as total' => function ($q) use ($request, $vendorLower, $applyVendorFilter) {
                    if ($vendorLower) {
                        $applyVendorFilter($q);
                    }
                    if ($request->filled('bulan')) {
                        $q->whereMonth('tanggal_jatuh_tempo', $request->bulan);
                    }
                    if ($request->filled('tahun')) {
                        $q->whereYear('tanggal_jatuh_tempo', $request->tahun);
                    }
                },
            ], 'nominal')
            ->orderBy('nama_kategori')
            ->get()
            ->filter(fn ($k) => $k->total > 0);

        $statusDist = [
            ['label' => 'Lunas',            'val' => $tagihans->where('status', 'paid')->count(),     'color' => '#10b981'],
            ['label' => 'Akan Jatuh Tempo', 'val' => $tagihans->where('status', 'upcoming')->count(), 'color' => '#f59e0b'],
            ['label' => 'Terlambat',        'val' => $tagihans->where('status', 'overdue')->count(),  'color' => '#ef4444'],
            ['label' => 'Draft',            'val' => $tagihans->where('status', 'draft')->count(),    'color' => '#3b82f6'],
        ];

        return view('laporan.index', compact(
            'vendors', 'kategoris', 'bulanList', 'trenList',
            'totalTagihan', 'sudahDibayar', 'belumDibayar',
            'terlambat', 'totalPengeluaran', 'tagihanTerbesar',
            'perKategori', 'statusDist'
        ));
    }
}
