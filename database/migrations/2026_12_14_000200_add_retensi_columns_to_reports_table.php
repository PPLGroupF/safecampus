<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-21 (SAF-495): retensi data laporan.
 *
 * - dianonimkan_at: waktu laporan dianonimkan oleh sistem setelah masa simpan berakhir.
 * - user_id boleh kosong, karena laporan yang dianonimkan tidak lagi terhubung ke akun pelapor.
 *   Foreign key dilepas dulu lalu dipasang lagi supaya perubahan kolom berjalan di MySQL dan SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->timestamp('dianonimkan_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('dianonimkan_at');
        });
    }
};
