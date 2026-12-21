<?php

namespace App\Http\Controllers;

use App\Models\KategoriTagihan;
use App\Models\Tagihan;
use App\Models\Vendor;
use App\Services\AktivitasService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class TagihanController extends Controller
{
    private function ensureSchemaReady(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (!Schema::hasColumn('tagihans', 'nama_vendor')) {
            DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS nama_vendor VARCHAR(255) NULL');
        }

        if (!Schema::hasColumn('tagihans', 'file_invoice')) {
            DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS file_invoice VARCHAR(255) NULL');
        }

        if (Schema::hasColumn('tagihans', 'kategori_id')) {
            DB::statement('ALTER TABLE tagihans ALTER COLUMN kategori_id DROP NOT NULL');
        }

        if (Schema::hasColumn('tagihans', 'vendor_id')) {
            DB::statement('ALTER TABLE tagihans ALTER COLUMN vendor_id DROP NOT NULL');
        }
    }

    private function resolveVendor(string $rawName): Vendor
    {
        $namaVendor = trim($rawName);

        return Vendor::whereRaw('LOWER(nama_vendor) = ?', [strtolower($namaVendor)])->first()
            ?? Vendor::create(['nama_vendor' => $namaVendor]);
    }

    public function index(Request $request)
    {
        $query = Tagihan::with(['kategori', 'vendor']);

        if ($request->filled('search')) {
            $keyword = '%' . strtolower(trim($request->search)) . '%';
            $query->where(function ($q) use ($keyword) {
                $q->whereRaw('LOWER(nomor_invoice) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(nama_tagihan) LIKE ?', [$keyword])
                    ->orWhereRaw("LOWER(COALESCE(nama_vendor, '')) LIKE ?", [$keyword]);
            });
        }

        $tagihans = $query->orderBy('created_at', 'desc')->get();
        $kategoris = KategoriTagihan::orderBy('nama_kategori')->get();

        $nextNumber = (Tagihan::max('id') ?? 0) + 1;
        $nextInvoice = 'INV-' . date('Y') . '-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);

        return view('tagihan.index', compact(
            'tagihans',
            'kategoris',
            'nextInvoice'
        ));
    }

    public function store(Request $request)
    {
        $this->ensureSchemaReady();

        $validated = $request->validate([
            'nomor_invoice'       => 'required|string|max:255|unique:tagihans,nomor_invoice',
            'nama_tagihan'        => 'required|string|max:255',
            'nama_vendor'         => 'required|string|max:255',
            'kategori_id'         => 'required|exists:kategori_tagihans,id',
            'nomor_kontrak'       => 'nullable|string|max:255',
            'nominal'             => 'required|numeric|min:0',
            'tanggal_invoice'     => 'required|date',
            'tanggal_jatuh_tempo' => 'required|date|after_or_equal:tanggal_invoice',
            'status'              => 'required|in:draft,upcoming,overdue,paid',
            'deskripsi'           => 'nullable|string',
            'file_invoice'        => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ], [
            'kategori_id.required'  => 'Kategori wajib dipilih.',
            'kategori_id.exists'    => 'Kategori yang dipilih tidak valid.',
            'status.in'             => 'Status tagihan tidak valid.',
            'file_invoice.uploaded' => 'File bukti invoice gagal diunggah. Pastikan ukuran tidak melebihi 10 MB.',
            'file_invoice.mimes'    => 'Bukti invoice harus berformat PDF, JPG, JPEG, PNG, atau WEBP.',
            'file_invoice.max'      => 'Ukuran file bukti invoice maksimal 10 MB.',
        ]);

        $newFilePath = null;
        if ($request->hasFile('file_invoice')) {
            $file = $request->file('file_invoice');
            if (!$file->isValid()) {
                return back()
                    ->withInput()
                    ->withErrors(['file_invoice' => 'File bukti invoice gagal diunggah: ' . $file->getErrorMessage()]);
            }

            $newFilePath = $file->store('invoices', 'public');
            if (!$newFilePath) {
                return back()
                    ->withInput()
                    ->withErrors(['file_invoice' => 'Gagal menyimpan file bukti invoice ke server.']);
            }
        }

        $vendor = $this->resolveVendor($validated['nama_vendor']);
        $tanggalReminder = Carbon::parse($validated['tanggal_jatuh_tempo'])
            ->subDays(7)
            ->format('Y-m-d');

        try {
            DB::transaction(function () use ($validated, $newFilePath, $vendor, $tanggalReminder) {
                $tagihan = Tagihan::create([
                    'user_id'             => auth()->id(),
                    'vendor_id'           => $vendor->id,
                    'nama_vendor'         => $vendor->nama_vendor,
                    'kategori_id'         => $validated['kategori_id'],
                    'nomor_invoice'       => $validated['nomor_invoice'],
                    'nama_tagihan'        => $validated['nama_tagihan'],
                    'nomor_kontrak'       => $validated['nomor_kontrak'] ?? null,
                    'nominal'             => $validated['nominal'],
                    'tanggal_invoice'     => $validated['tanggal_invoice'],
                    'tanggal_jatuh_tempo' => $validated['tanggal_jatuh_tempo'],
                    'tanggal_reminder'    => $tanggalReminder,
                    'status'              => $validated['status'],
                    'deskripsi'           => $validated['deskripsi'] ?? null,
                    'file_invoice'        => $newFilePath,
                ]);

                AktivitasService::log(
                    'Tambah Tagihan',
                    'Tagihan',
                    $tagihan->id,
                    'Menambahkan tagihan ' . $tagihan->nomor_invoice
                );
            });
        } catch (\Throwable $e) {
            if ($newFilePath && Storage::disk('public')->exists($newFilePath)) {
                Storage::disk('public')->delete($newFilePath);
            }
            throw $e;
        }

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Tagihan berhasil ditambahkan.');
    }

    public function update(Request $request, Tagihan $tagihan)
    {
        $this->ensureSchemaReady();

        $validated = $request->validate([
            'nomor_invoice'       => 'required|string|max:255|unique:tagihans,nomor_invoice,' . $tagihan->id,
            'nama_tagihan'        => 'required|string|max:255',
            'nama_vendor'         => 'required|string|max:255',
            'kategori_id'         => 'required|exists:kategori_tagihans,id',
            'nomor_kontrak'       => 'nullable|string|max:255',
            'nominal'             => 'required|numeric|min:0',
            'tanggal_invoice'     => 'required|date',
            'tanggal_jatuh_tempo' => 'required|date|after_or_equal:tanggal_invoice',
            'status'              => 'required|in:draft,upcoming,overdue,paid',
            'deskripsi'           => 'nullable|string',
            'file_invoice'        => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ], [
            'kategori_id.required'  => 'Kategori wajib dipilih.',
            'kategori_id.exists'    => 'Kategori yang dipilih tidak valid.',
            'status.in'             => 'Status tagihan tidak valid.',
            'file_invoice.uploaded' => 'File bukti invoice gagal diunggah. Pastikan ukuran tidak melebihi 10 MB.',
            'file_invoice.mimes'    => 'Bukti invoice harus berformat PDF, JPG, JPEG, PNG, atau WEBP.',
            'file_invoice.max'      => 'Ukuran file bukti invoice maksimal 10 MB.',
        ]);

        $oldFilePath = $tagihan->file_invoice;
        $newFilePath = null;

        if ($request->hasFile('file_invoice')) {
            $file = $request->file('file_invoice');
            if (!$file->isValid()) {
                return back()
                    ->withInput()
                    ->withErrors(['file_invoice' => 'File bukti invoice gagal diunggah: ' . $file->getErrorMessage()]);
            }

            $newFilePath = $file->store('invoices', 'public');
            if (!$newFilePath) {
                return back()
                    ->withInput()
                    ->withErrors(['file_invoice' => 'Gagal menyimpan file bukti invoice ke server.']);
            }
        }

        $vendor = $this->resolveVendor($validated['nama_vendor']);
        $tanggalReminder = Carbon::parse($validated['tanggal_jatuh_tempo'])
            ->subDays(7)
            ->format('Y-m-d');

        try {
            DB::transaction(function () use ($tagihan, $validated, $newFilePath, $oldFilePath, $vendor, $tanggalReminder) {
                $tagihan->update([
                    'vendor_id'           => $vendor->id,
                    'nama_vendor'         => $vendor->nama_vendor,
                    'kategori_id'         => $validated['kategori_id'],
                    'nomor_invoice'       => $validated['nomor_invoice'],
                    'nama_tagihan'        => $validated['nama_tagihan'],
                    'nomor_kontrak'       => $validated['nomor_kontrak'] ?? null,
                    'nominal'             => $validated['nominal'],
                    'tanggal_invoice'     => $validated['tanggal_invoice'],
                    'tanggal_jatuh_tempo' => $validated['tanggal_jatuh_tempo'],
                    'tanggal_reminder'    => $tanggalReminder,
                    'status'              => $validated['status'],
                    'deskripsi'           => $validated['deskripsi'] ?? null,
                    'file_invoice'        => $newFilePath ?? $oldFilePath,
                ]);

                AktivitasService::log(
                    'Edit Tagihan',
                    'Tagihan',
                    $tagihan->id,
                    'Mengubah tagihan ' . $tagihan->nomor_invoice
                );
            });
        } catch (\Throwable $e) {
            if ($newFilePath && Storage::disk('public')->exists($newFilePath)) {
                Storage::disk('public')->delete($newFilePath);
            }
            throw $e;
        }

        if ($newFilePath && $oldFilePath && $oldFilePath !== $newFilePath && Storage::disk('public')->exists($oldFilePath)) {
            Storage::disk('public')->delete($oldFilePath);
        }

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Tagihan berhasil diperbarui.');
    }

    public function destroy(Tagihan $tagihan)
    {
        if ($tagihan->file_invoice && Storage::disk('public')->exists($tagihan->file_invoice)) {
            Storage::disk('public')->delete($tagihan->file_invoice);
        }

        AktivitasService::log(
            'Hapus Tagihan',
            'Tagihan',
            $tagihan->id,
            'Menghapus tagihan ' . $tagihan->nomor_invoice
        );

        $tagihan->delete();

        return redirect()
            ->route('tagihan.index')
            ->with('success', 'Tagihan berhasil dihapus.');
    }
}
