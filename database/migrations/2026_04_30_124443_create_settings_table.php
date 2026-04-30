<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->string('group')->default('general');
            $table->timestamps();
        });

        // Seed default values
        $defaults = [
            ['key' => 'app_logo', 'value' => null, 'group' => 'mobile'],
            ['key' => 'nama_desa', 'value' => 'Pemerintah Desa', 'group' => 'mobile'],
            ['key' => 'app_version_code', 'value' => '1', 'group' => 'mobile'],
            ['key' => 'app_force_update', 'value' => '0', 'group' => 'mobile'],
            ['key' => 'app_download_url', 'value' => null, 'group' => 'mobile'],
        ];

        foreach ($defaults as $default) {
            DB::table('settings')->insert(array_merge($default, [
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
