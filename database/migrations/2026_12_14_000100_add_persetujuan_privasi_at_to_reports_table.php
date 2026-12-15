<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PBI-22 (SAF-498): waktu pelapor menyetujui Kebijakan Privasi saat mengirim laporan.
 * Laporan lama (sebelum fitur ini ada) bernilai kosong.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->timestamp('persetujuan_privasi_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn('persetujuan_privasi_at');
        });
    }
};
