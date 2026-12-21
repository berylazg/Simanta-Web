<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\AktivitasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    private function ensureSchemaReady(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (!Schema::hasColumn('pembayarans', 'file_bukti')) {
            DB::statement('ALTER TABLE pembayarans ADD COLUMN IF NOT EXISTS file_bukti VARCHAR(255) NULL');
        }
    }

    public function index()
    {
        $tagihans = Tagihan::with(['kategori', 'vendor'])
            ->whereIn('status', ['upcoming', 'overdue', 'draft'])
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->get();

        $riwayatPembayarans = Pembayaran::with(['tagihan.vendor', 'tagihan.kategori'])
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return view('pembayaran.index', compact('tagihans', 'riwayatPembayarans'));
    }

    public function getTagihan($id)
    {
        $tagihan = Tagihan::with(['kategori', 'vendor', 'reminders'])->findOrFail($id);
        return response()->json($tagihan);
    }

    public function store(Request $request)
    {
        $this->ensureSchemaReady();

        $validated = $request->validate([
            'tagihan_id'      => 'required|exists:tagihans,id',
            'tanggal_bayar'   => 'required|date',
            'metode_bayar'    => 'required|in:transfer_bank,tunai,cek,giro,lainnya',
            'jumlah_bayar'    => 'required|numeric|min:0',
            'nomor_referensi' => 'nullable|string|max:255',
            'catatan'         => 'nullable|string',
            'file_bukti'      => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ], [
            'tagihan_id.required'    => 'Pilih tagihan terlebih dahulu.',
            'tanggal_bayar.required' => 'Tanggal bayar wajib diisi.',
            'metode_bayar.required'  => 'Metode pembayaran wajib dipilih.',
            'metode_bayar.in'        => 'Metode pembayaran tidak valid.',
            'jumlah_bayar.required'  => 'Jumlah bayar wajib diisi.',
            'file_bukti.uploaded'    => 'File bukti pembayaran gagal diunggah. Pastikan ukuran tidak melebihi 10 MB.',
            'file_bukti.mimes'       => 'Bukti pembayaran harus berformat PDF, JPG, JPEG, PNG, atau WEBP.',
            'file_bukti.max'         => 'Ukuran file bukti pembayaran maksimal 10 MB.',
        ]);

        $tagihan = Tagihan::findOrFail($validated['tagihan_id']);
        if ($tagihan->status === 'paid') {
            return back()
                ->withInput()
                ->withErrors(['tagihan_id' => 'Tagihan ini sudah tercatat lunas.']);
        }

        $filePath = null;
        if ($request->hasFile('file_bukti')) {
            $file = $request->file('file_bukti');
            if (!$file->isValid()) {
                return back()
                    ->withInput()
                    ->withErrors(['file_bukti' => 'File bukti pembayaran gagal diunggah: ' . $file->getErrorMessage()]);
            }

            $filePath = $file->store('bukti_pembayaran', 'public');
            if (!$filePath) {
                return back()
                    ->withInput()
                    ->withErrors(['file_bukti' => 'Gagal menyimpan file bukti pembayaran ke server.']);
            }
        }

        try {
            DB::transaction(function () use ($validated, $tagihan, $filePath) {
                $pembayaran = Pembayaran::create([
                    'tagihan_id'      => $tagihan->id,
                    'user_id'         => auth()->id(),
                    'tanggal_bayar'   => $validated['tanggal_bayar'],
                    'jumlah_bayar'    => $validated['jumlah_bayar'],
                    'metode_bayar'    => $validated['metode_bayar'],
                    'nomor_referensi' => $validated['nomor_referensi'] ?? null,
                    'file_bukti'      => $filePath,
                    'catatan'         => $validated['catatan'] ?? null,
                ]);

                $tagihan->update(['status' => 'paid']);

                Notifikasi::create([
                    'tagihan_id' => $tagihan->id,
                    'tipe'       => 'paid',
                    'pesan'      => "Tagihan {$tagihan->nama_tagihan} telah Lunas",
                ]);

                AktivitasService::log(
                    'Pembayaran Tagihan',
                    'Pembayaran',
                    $pembayaran->id,
                    'Pembayaran invoice ' . $tagihan->nomor_invoice .
                    ' sebesar Rp ' . number_format($pembayaran->jumlah_bayar, 0, ',', '.') .
                    ' berhasil dicatat.'
                );

                AktivitasService::log(
                    'Tagihan Lunas',
                    'Tagihan',
                    $tagihan->id,
                    'Status tagihan ' . $tagihan->nomor_invoice . ' berubah menjadi Lunas.'
                );
            });
        } catch (\Throwable $e) {
            if ($filePath && Storage::disk('public')->exists($filePath)) {
                Storage::disk('public')->delete($filePath);
            }
            throw $e;
        }

        return redirect()->route('pembayaran.index')
            ->with('success', 'Pembayaran ' . $tagihan->nomor_invoice . ' berhasil dicatat! Status diubah menjadi Lunas.');
    }
}
