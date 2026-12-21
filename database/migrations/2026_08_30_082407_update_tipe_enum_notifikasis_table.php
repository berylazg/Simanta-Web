<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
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
        } elseif ($driver === 'mysql') {
            DB::statement("ALTER TABLE notifikasis MODIFY tipe VARCHAR(50) NOT NULL DEFAULT 'system'");
        }
    }

    public function down(): void
    {
        // Biarkan VARCHAR(50) agar data 'upcoming'/'overdue'/'paid' tetap aman.
    }
};
