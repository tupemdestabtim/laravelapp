<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // For MySQL/MariaDB
        DB::statement("ALTER TABLE transaksi MODIFY COLUMN status ENUM('pending', 'proses', 'lunas', 'ditolak') DEFAULT 'pending'");
    }

    public function down(): void
    {
        // Note: This might fail if there are already 'ditolak' records
        DB::statement("ALTER TABLE transaksi MODIFY COLUMN status ENUM('pending', 'proses', 'lunas') DEFAULT 'pending'");
    }
};
