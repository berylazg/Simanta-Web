<?php

namespace Database\Seeders;

use App\Models\KategoriTagihan;
use Illuminate\Database\Seeder;

class KategoriTagihanSeeder extends Seeder
{
    public function run(): void
    {
        $kategoris = [
            [
                'nama_kategori' => 'Sewa Kendaraan',
                'deskripsi'     => 'Biaya sewa kendaraan operasional kantor',
            ],
            [
                'nama_kategori' => 'Sewa Rumah',
                'deskripsi'     => 'Biaya sewa rumah dinas atau kantor',
            ],
            [
                'nama_kategori' => 'Sewa Laptop / Alat IT',
                'deskripsi'     => 'Sewa perangkat laptop, komputer, dan alat IT',
            ],
            [
                'nama_kategori' => 'Tagihan Internet',
                'deskripsi'     => 'Tagihan layanan internet kantor',
            ],
            [
                'nama_kategori' => 'Listrik & Air',
                'deskripsi'     => 'Tagihan utilitas listrik, air, dan operasional gedung',
            ],
            [
                'nama_kategori' => 'Lainnya',
                'deskripsi'     => 'Tagihan operasional lainnya',
            ],
        ];

        foreach ($kategoris as $item) {
            KategoriTagihan::firstOrCreate(
                ['nama_kategori' => $item['nama_kategori']],
                ['deskripsi' => $item['deskripsi']]
            );
        }
    }
}
