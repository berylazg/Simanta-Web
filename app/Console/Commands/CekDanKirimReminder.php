<?php

namespace App\Console\Commands;

use App\Mail\TagihanReminderMail;
use App\Models\Notifikasi;
use App\Models\Reminder;
use App\Models\ReminderSetting;
use App\Models\Tagihan;
use App\Services\AktivitasService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class CekDanKirimReminder extends Command
{
    protected $signature = 'app:cek-dan-kirim-reminder';
    protected $description = 'Cek tagihan jatuh tempo dan kirim reminder otomatis';

    public function handle(): int
    {
        $today = Carbon::today();

        // Selalu perbarui status tagihan upcoming yang sudah lewat jatuh tempo menjadi overdue
        Tagihan::where('status', 'upcoming')
            ->whereDate('tanggal_jatuh_tempo', '<', $today)
            ->update(['status' => 'overdue']);

        $setting = ReminderSetting::first();

        if (!$setting || !$setting->status) {
            $this->info('Reminder dinonaktifkan.');
            return self::SUCCESS;
        }

        if (empty($setting->admin_email)) {
            $this->warn('Email admin belum diatur.');
            return self::SUCCESS;
        }

        $jamSekarang = now()->format('H:i');
        $jamDatabase = $setting->reminder_time ? substr($setting->reminder_time, 0, 5) : '08:00';

        if ($jamSekarang < $jamDatabase) {
            $this->info("Belum waktunya reminder. Sekarang {$jamSekarang}, jadwal {$jamDatabase}.");
            return self::SUCCESS;
        }

        $reminderHari = [];
        if ($setting->h30) $reminderHari[] = 30;
        if ($setting->h14) $reminderHari[] = 14;
        if ($setting->h7)  $reminderHari[] = 7;
        if ($setting->h3)  $reminderHari[] = 3;
        if ($setting->h1)  $reminderHari[] = 1;

        foreach ($reminderHari as $h) {
            $target = $today->copy()->addDays($h);
            $marker = "Reminder H-{$h} berhasil dikirim";

            $tagihans = Tagihan::with('vendor')
                ->where('status', 'upcoming')
                ->whereDate('tanggal_jatuh_tempo', $target)
                ->get();

            foreach ($tagihans as $t) {
                $sudahDikirim = Reminder::where('tagihan_id', $t->id)
                    ->where('status_kirim', 'terkirim')
                    ->where('pesan', $marker)
                    ->exists();

                $gagalHariIni = Reminder::where('tagihan_id', $t->id)
                    ->where('status_kirim', 'gagal')
                    ->where('pesan', 'LIKE', "Gagal H-{$h}:%")
                    ->whereDate('created_at', $today)
                    ->exists();

                if ($sudahDikirim || $gagalHariIni) {
                    continue;
                }

                try {
                    Mail::to($setting->admin_email)
                        ->send(new TagihanReminderMail($t, "H-{$h}"));

                    Reminder::create([
                        'tagihan_id'   => $t->id,
                        'waktu_kirim'  => now(),
                        'status_kirim' => 'terkirim',
                        'email_tujuan' => $setting->admin_email,
                        'pesan'        => $marker,
                    ]);

                    Notifikasi::create([
                        'tagihan_id' => $t->id,
                        'tipe'       => 'upcoming',
                        'pesan'      => "Tagihan {$t->nama_tagihan} akan jatuh tempo dalam {$h} hari",
                    ]);

                    AktivitasService::log(
                        'Reminder Otomatis',
                        'Tagihan',
                        $t->id,
                        "Reminder H-{$h} berhasil dikirim untuk invoice {$t->nomor_invoice}"
                    );
                } catch (\Throwable $e) {
                    Reminder::create([
                        'tagihan_id'   => $t->id,
                        'waktu_kirim'  => now(),
                        'status_kirim' => 'gagal',
                        'email_tujuan' => $setting->admin_email,
                        'pesan'        => "Gagal H-{$h}: " . $e->getMessage(),
                    ]);

                    AktivitasService::log(
                        'Reminder Gagal',
                        'Tagihan',
                        $t->id,
                        "Gagal mengirim reminder H-{$h} untuk invoice {$t->nomor_invoice}"
                    );
                }
            }
        }

        // Pengingat keterlambatan: H+1, H+3, H+7
        foreach ([1, 3, 7] as $h) {
            $target = $today->copy()->subDays($h);
            $marker = "Reminder Overdue H+{$h} berhasil dikirim";

            $tagihans = Tagihan::with('vendor')
                ->whereIn('status', ['upcoming', 'overdue'])
                ->whereDate('tanggal_jatuh_tempo', $target)
                ->get();

            foreach ($tagihans as $t) {
                if ($t->status !== 'overdue') {
                    $t->update(['status' => 'overdue']);
                }

                $sudahDikirim = Reminder::where('tagihan_id', $t->id)
                    ->where('status_kirim', 'terkirim')
                    ->where('pesan', $marker)
                    ->exists();

                $gagalHariIni = Reminder::where('tagihan_id', $t->id)
                    ->where('status_kirim', 'gagal')
                    ->where('pesan', 'LIKE', "Gagal Overdue H+{$h}:%")
                    ->whereDate('created_at', $today)
                    ->exists();

                if ($sudahDikirim || $gagalHariIni) {
                    continue;
                }

                try {
                    Mail::to($setting->admin_email)
                        ->send(new TagihanReminderMail($t, "H+{$h} Terlambat"));

                    Reminder::create([
                        'tagihan_id'   => $t->id,
                        'waktu_kirim'  => now(),
                        'status_kirim' => 'terkirim',
                        'email_tujuan' => $setting->admin_email,
                        'pesan'        => $marker,
                    ]);

                    Notifikasi::create([
                        'tagihan_id' => $t->id,
                        'tipe'       => 'overdue',
                        'pesan'      => "Tagihan {$t->nama_tagihan} sudah terlambat {$h} hari",
                    ]);

                    AktivitasService::log(
                        'Reminder Overdue',
                        'Tagihan',
                        $t->id,
                        "Reminder keterlambatan H+{$h} dikirim untuk invoice {$t->nomor_invoice}"
                    );
                } catch (\Throwable $e) {
                    Reminder::create([
                        'tagihan_id'   => $t->id,
                        'waktu_kirim'  => now(),
                        'status_kirim' => 'gagal',
                        'email_tujuan' => $setting->admin_email,
                        'pesan'        => "Gagal Overdue H+{$h}: " . $e->getMessage(),
                    ]);

                    AktivitasService::log(
                        'Reminder Gagal',
                        'Tagihan',
                        $t->id,
                        "Gagal mengirim reminder keterlambatan H+{$h} untuk invoice {$t->nomor_invoice}"
                    );
                }
            }
        }

        $this->info('Pengecekan reminder selesai.');
        return self::SUCCESS;
    }
}
