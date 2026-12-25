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
       Schema::create('facilities', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->enum('type', ['hospital', 'clinic', 'pharmacy', 'medical_point'])->default('clinic');
        $table->string('governorate'); // غزة، الشمال، الوسطى، خانيونس، رفح
        $table->string('address')->nullable();
        $table->string('phone')->nullable();
        $table->boolean('is_active')->default(true);
        $table->timestamps();
        $table->softDeletes();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('facilities');
    }
};
