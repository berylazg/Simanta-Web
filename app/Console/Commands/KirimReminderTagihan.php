<?php

namespace App\Console\Commands;

use App\Mail\TagihanReminderMail;
use App\Models\Reminder;
use App\Models\ReminderSetting;
use App\Models\Tagihan;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class KirimReminderTagihan extends Command
{
    protected $signature = 'reminder:kirim';
    protected $description = 'Kirim email reminder untuk tagihan yang akan jatuh tempo atau terlambat';

    public function handle(): int
    {
        $setting = ReminderSetting::first();
        $emailTujuan = $setting?->admin_email ?: config('mail.from.address');

        if (empty($emailTujuan)) {
            $this->warn('Email tujuan belum dikonfigurasi pada Pengaturan maupun MAIL_FROM_ADDRESS.');
            return self::SUCCESS;
        }

        $this->info('Mengecek tagihan yang perlu direminder...');

        $tagihanPerluReminder = Tagihan::with('vendor')
            ->whereIn('status', ['upcoming', 'overdue'])
            ->where(function ($q) {
                $q->whereDate('tanggal_reminder', '<=', Carbon::today())
                    ->orWhere('status', 'overdue');
            })
            ->get();

        $count = 0;

        foreach ($tagihanPerluReminder as $tagihan) {
            $sudahDikirimHariIni = Reminder::where('tagihan_id', $tagihan->id)
                ->where('status_kirim', 'terkirim')
                ->whereDate('created_at', Carbon::today())
                ->exists();

            if ($sudahDikirimHariIni) {
                continue;
            }

            $label = $tagihan->status === 'overdue' ? 'Terlambat' : 'Jatuh Tempo';

            try {
                Mail::to($emailTujuan)->send(new TagihanReminderMail($tagihan, $label));

                Reminder::create([
                    'tagihan_id'   => $tagihan->id,
                    'waktu_kirim'  => now(),
                    'status_kirim' => 'terkirim',
                    'email_tujuan' => $emailTujuan,
                    'pesan'        => 'Reminder otomatis harian: ' . $tagihan->nomor_invoice,
                ]);

                $count++;
                $this->info("Terkirim: {$tagihan->nomor_invoice}");
            } catch (\Throwable $e) {
                Reminder::create([
                    'tagihan_id'   => $tagihan->id,
                    'waktu_kirim'  => now(),
                    'status_kirim' => 'gagal',
                    'email_tujuan' => $emailTujuan,
                    'pesan'        => 'Gagal: ' . $e->getMessage(),
                ]);
                $this->error("Gagal: {$tagihan->nomor_invoice}");
            }
        }

        $this->info("Selesai! Total {$count} email reminder terkirim.");
        return self::SUCCESS;
    }
}
