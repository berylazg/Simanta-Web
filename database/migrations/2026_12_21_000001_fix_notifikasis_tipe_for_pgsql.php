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
            if (Schema::hasTable('notifikasis')) {
                DB::unprepared(<<<'SQL'
DO $$
DECLARE
    r RECORD;
BEGIN
    FOR r IN
        SELECT conname
        FROM pg_constraint
        WHERE conrelid = 'notifikasis'::regclass
          AND contype = 'c'
          AND pg_get_constraintdef(oid) ILIKE '%tipe%'
    LOOP
        EXECUTE 'ALTER TABLE notifikasis DROP CONSTRAINT IF EXISTS ' || quote_ident(r.conname);
    END LOOP;
END $$;
SQL);
                DB::statement("ALTER TABLE notifikasis ALTER COLUMN tipe TYPE VARCHAR(50) USING tipe::text");
                DB::statement("ALTER TABLE notifikasis ALTER COLUMN tipe SET DEFAULT 'system'");
            }

            if (Schema::hasTable('tagihans')) {
                DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS nama_vendor VARCHAR(255) NULL');
                DB::statement('ALTER TABLE tagihans ADD COLUMN IF NOT EXISTS file_invoice VARCHAR(255) NULL');

                if (Schema::hasColumn('tagihans', 'kategori_id')) {
                    DB::statement('ALTER TABLE tagihans ALTER COLUMN kategori_id DROP NOT NULL');
                }
                if (Schema::hasColumn('tagihans', 'vendor_id')) {
                    DB::statement('ALTER TABLE tagihans ALTER COLUMN vendor_id DROP NOT NULL');
                }
            }

            if (Schema::hasTable('pembayarans')) {
                DB::statement('ALTER TABLE pembayarans ADD COLUMN IF NOT EXISTS file_bukti VARCHAR(255) NULL');
            }
        } elseif ($driver === 'mysql') {
            if (Schema::hasTable('notifikasis')) {
                DB::statement("ALTER TABLE notifikasis MODIFY tipe VARCHAR(50) NOT NULL DEFAULT 'system'");
            }

            if (Schema::hasTable('tagihans')) {
                Schema::table('tagihans', function (Blueprint $table) {
                    if (!Schema::hasColumn('tagihans', 'nama_vendor')) {
                        $table->string('nama_vendor')->nullable()->after('vendor_id');
                    }
                    if (!Schema::hasColumn('tagihans', 'file_invoice')) {
                        $table->string('file_invoice')->nullable()->after('deskripsi');
                    }
                });
            }

            if (Schema::hasTable('pembayarans') && !Schema::hasColumn('pembayarans', 'file_bukti')) {
                Schema::table('pembayarans', function (Blueprint $table) {
                    $table->string('file_bukti')->nullable()->after('nomor_referensi');
                });
            }
        }
    }

    public function down(): void
    {
        // Biarkan skema tetap kompatibel untuk data produksi.
    }
};
