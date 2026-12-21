<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS nama_vendor VARCHAR(255) NULL');
            DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS file_invoice VARCHAR(255) NULL');

            if (Schema::hasColumn('tagihans', 'kategori_id')) {
                DB::statement('ALTER TABLE tagihans ALTER COLUMN kategori_id DROP NOT NULL');
            }

            if (Schema::hasColumn('tagihans', 'vendor_id')) {
                DB::statement('ALTER TABLE tagihans ALTER COLUMN vendor_id DROP NOT NULL');
            }
        } else {
            Schema::table('tagihans', function (Blueprint $table) {
                if (!Schema::hasColumn('tagihans', 'nama_vendor')) {
                    $table->string('nama_vendor')->nullable()->after('vendor_id');
                }
                if (!Schema::hasColumn('tagihans', 'file_invoice')) {
                    $table->string('file_invoice')->nullable()->after('deskripsi');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tagihans', 'nama_vendor')) {
            Schema::table('tagihans', function (Blueprint $table) {
                $table->dropColumn('nama_vendor');
            });
        }
    }
};
