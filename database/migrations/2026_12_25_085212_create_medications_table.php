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
     Schema::create('medications', function (Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->string('generic_name')->nullable();
        $table->string('category')->nullable();
        $table->string('dosage_form')->nullable(); // أقراص، شراب، حقن...
        $table->enum('availability_status', ['available', 'low_stock', 'out_of_stock'])->default('available');
        $table->timestamps();
        $table->softDeletes();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medications');
    }
};