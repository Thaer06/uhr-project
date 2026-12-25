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
    Schema::create('prescriptions', function (Blueprint $table) {
        $table->id();
        $table->foreignId('medical_visit_id')->constrained('medical_visits')->cascadeOnDelete();
        $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
        $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('medication_id')->constrained('medications')->restrictOnDelete();
        $table->string('dosage'); // الجرعة
        $table->string('frequency'); // عدد المرات يومياً
        $table->string('duration'); // مدة الاستخدام
        $table->text('instructions')->nullable();
        $table->enum('status', ['active', 'dispensed', 'cancelled'])->default('active');
        $table->timestamps();
        $table->softDeletes();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prescriptions');
    }
};