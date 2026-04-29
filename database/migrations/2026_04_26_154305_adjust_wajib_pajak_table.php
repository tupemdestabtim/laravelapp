<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wajib_pajak', function (Blueprint $table) {
            // Ubah yang sudah ada menjadi nullable
            $table->text('alamat')->nullable()->change();
            $table->decimal('luas_tanah', 12, 2)->nullable()->change();
            
            // Tambah kolom baru
            $table->decimal('denda', 15, 2)->default(0)->after('nominal_pajak');
            $table->decimal('total', 15, 2)->default(0)->after('denda');
            $table->string('status_pembayaran')->default('Belum Bayar')->after('tahun'); // Lunas | Belum Bayar
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->dropColumn(['denda', 'total', 'status_pembayaran']);
        });
    }
};
