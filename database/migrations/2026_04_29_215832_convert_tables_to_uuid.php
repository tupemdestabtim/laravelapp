<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Matikan foreign key checks
        Schema::disableForeignKeyConstraints();

        // 2. Transaksi: Ubah id menjadi UUID string, dan wajib_pajak_id menjadi string
        Schema::table('transaksi', function (Blueprint $table) {
            $table->uuid('uuid_tmp')->nullable()->after('id');
        });

        // Isi uuid_tmp untuk data lama (jika ada)
        DB::table('transaksi')->cursor()->each(function ($row) {
            DB::table('transaksi')->where('id', $row->id)->update(['uuid_tmp' => (string) str()->uuid()]);
        });

        Schema::table('transaksi', function (Blueprint $table) {
            // Kita tidak bisa langsung ganti PK auto-increment di beberapa DB tanpa drop
            // Jadi kita ganti strateginya: tambahkan kolom 'id_client' (UUID) sebagai identifier utama untuk sync
            $table->uuid('id_client')->nullable()->unique()->after('id');
        });

        // Update data lama agar punya id_client
        DB::table('transaksi')->whereNull('id_client')->cursor()->each(function ($row) {
            DB::table('transaksi')->where('id', $row->id)->update(['id_client' => (string) str()->uuid()]);
        });

        // 3. Wajib Pajak: Tambahkan id_client (UUID)
        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->uuid('id_client')->nullable()->unique()->after('id');
        });

        // Update data lama
        DB::table('wajib_pajak')->whereNull('id_client')->cursor()->each(function ($row) {
            DB::table('wajib_pajak')->where('id', $row->id)->update(['id_client' => (string) str()->uuid()]);
        });

        Schema::enableForeignKeyConstraints();
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn('id_client');
            $table->dropColumn('uuid_tmp');
        });

        Schema::table('wajib_pajak', function (Blueprint $table) {
            $table->dropColumn('id_client');
        });
    }
};
