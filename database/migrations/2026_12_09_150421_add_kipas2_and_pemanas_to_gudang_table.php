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
        Schema::table('gudang', function (Blueprint $table) {
            $table->boolean('kipas2')->default(false)->after('kipas');
            $table->boolean('pemanas')->default(false)->after('kipas2');
            $table->boolean('is_manual_kipas2')->default(false)->after('is_manual_kipas');
            $table->boolean('is_manual_pemanas')->default(false)->after('is_manual_kipas2');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gudang', function (Blueprint $table) {
            $table->dropColumn([
                'kipas2',
                'pemanas',
                'is_manual_kipas2',
                'is_manual_pemanas',
            ]);
        });
    }
};
