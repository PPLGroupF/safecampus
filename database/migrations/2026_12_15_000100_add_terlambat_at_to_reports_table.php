<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-23 (SAF-500): waktu laporan ditandai terlambat karena belum ditangani minimal 3 hari.
 * Kembali kosong setiap kali status laporan berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->timestamp('terlambat_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('terlambat_at');
        });
    }
};
