<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS nama_vendor VARCHAR(255) NULL');

        if (Schema::hasColumn('tagihans', 'kategori_id')) {
            DB::statement('ALTER TABLE tagihans ALTER COLUMN kategori_id DROP NOT NULL');
        }

        if (Schema::hasColumn('tagihans', 'vendor_id')) {
            DB::statement('ALTER TABLE tagihans ALTER COLUMN vendor_id DROP NOT NULL');
        }
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tagihans DROP COLUMN IF EXISTS nama_vendor');
    }
};
