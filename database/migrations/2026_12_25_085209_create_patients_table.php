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
    Schema::create('patients', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
        $table->uuid('uuid')->unique(); // المعرّف الثابت لرمز الـ QR
        $table->string('access_pin')->nullable(); // رمز PIN المشفر للتحقق
        $table->date('date_of_birth')->nullable();
        $table->enum('gender', ['male', 'female'])->nullable();
        $table->string('governorate')->nullable();
        $table->string('blood_type', 5)->nullable();
        $table->text('allergies')->nullable(); // مشفّر
        $table->text('chronic_diseases')->nullable(); // مشفّر
        $table->string('emergency_contact_name')->nullable();
        $table->string('emergency_contact_phone')->nullable();
        $table->boolean('show_emergency_card')->default(true);
        $table->timestamps();
        $table->softDeletes();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
