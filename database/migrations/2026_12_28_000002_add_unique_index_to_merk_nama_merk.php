<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merk', function (Blueprint $table) {
            $table->unique('nama_merk');
        });
    }

    public function down(): void
    {
        Schema::table('merk', function (Blueprint $table) {
            $table->dropUnique('merk_nama_merk_unique');
        });
    }
};
