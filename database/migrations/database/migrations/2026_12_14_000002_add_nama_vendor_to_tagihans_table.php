<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tagihans', function (Blueprint $table) {
            if (!Schema::hasColumn('tagihans', 'nama_vendor')) {
                $table->string('nama_vendor')->nullable()->after('user_id');
            }
            if (Schema::hasColumn('tagihans', 'vendor_id')) {
                $table->unsignedBigInteger('vendor_id')->nullable()->change();
            }
            if (Schema::hasColumn('tagihans', 'kategori_id')) {
                $table->unsignedBigInteger('kategori_id')->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tagihans', function (Blueprint $table) {
            if (Schema::hasColumn('tagihans', 'nama_vendor')) {
                $table->dropColumn('nama_vendor');
            }
        });
    }
};
