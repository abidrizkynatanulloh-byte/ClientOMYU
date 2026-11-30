<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('varian_produk', function (Blueprint $table) {
            $table->string('mode_buah', 20)->nullable()->after('nama');
        });
    }

    public function down(): void
    {
        Schema::table('varian_produk', function (Blueprint $table) {
            $table->dropColumn('mode_buah');
        });
    }
};
