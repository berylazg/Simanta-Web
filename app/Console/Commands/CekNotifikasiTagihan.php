<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CekNotifikasiTagihan extends Command
{
    protected $signature = 'tagihan:cek-notifikasi';
    protected $description = 'Dialihkan ke app:cek-dan-kirim-reminder agar tidak terjadi notifikasi ganda';

    public function handle(): int
    {
        return $this->call('app:cek-dan-kirim-reminder');
    }
}
