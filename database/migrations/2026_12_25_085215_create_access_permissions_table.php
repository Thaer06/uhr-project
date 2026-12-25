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
   Schema::create('access_permissions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
        $table->foreignId('doctor_id')->nullable()->constrained('users')->cascadeOnDelete();
        $table->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
        $table->enum('access_method', ['pin', 'qr_approval', 'emergency_override'])->default('pin');
        $table->enum('status', ['pending', 'approved', 'revoked', 'expired'])->default('approved');
        $table->timestamp('granted_at')->nullable();
        $table->timestamp('expires_at')->nullable();
        $table->timestamps();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('access_permissions');
    }
};
