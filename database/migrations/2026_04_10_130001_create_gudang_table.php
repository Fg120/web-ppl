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
        Schema::create('gudang', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('kode')->unique();
            $table->boolean('is_active')->default(true);
            
            // Controls
            $table->integer('ventilasi')->default(0);
            $table->integer('kipas')->default(0);
            $table->boolean('alarm')->default(false);
            
            // Manual Toggles
            $table->boolean('is_manual_ventilasi')->default(false);
            $table->boolean('is_manual_kipas')->default(false);
            
            // Thresholds
            $table->decimal('min_suhu', 5, 2)->nullable();
            $table->decimal('max_suhu', 5, 2)->nullable();
            $table->decimal('min_kelembaban', 5, 2)->nullable();
            $table->decimal('max_kelembaban', 5, 2)->nullable();

            $table->timestamp('last_alert_at')->nullable();
            $table->timestamp('anomaly_started_at')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gudang');
    }
};
