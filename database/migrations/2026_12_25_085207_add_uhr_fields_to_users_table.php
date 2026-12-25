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
       Schema::table('users', function (Blueprint $table) {
        $table->string('national_id')->unique()->nullable()->after('name');
        $table->string('phone')->nullable()->after('email');
        $table->enum('role', ['patient', 'doctor', 'facility_admin', 'health_authority', 'admin'])
              ->default('patient')
              ->after('password');
        $table->foreignId('facility_id')->nullable()->after('role')->constrained('facilities')->nullOnDelete();
        $table->string('specialization')->nullable()->after('facility_id');
        $table->string('license_number')->nullable()->after('specialization');
        $table->boolean('is_active')->default(true)->after('license_number');
        $table->softDeletes();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
    Schema::table('users', function (Blueprint $table) {
        $table->dropForeign(['facility_id']);
        $table->dropColumn([
            'national_id', 'phone', 'role', 'facility_id',
            'specialization', 'license_number', 'is_active', 'deleted_at'
        ]);
      });
    }
};
