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
      Schema::create('medical_visits', function (Blueprint $table) {
        $table->id();
        $table->foreignId('patient_id')->constrained('patients')->cascadeOnDelete();
        $table->foreignId('doctor_id')->nullable()->constrained('users')->nullOnDelete();
        $table->foreignId('facility_id')->nullable()->constrained('facilities')->nullOnDelete();
        $table->dateTime('visit_date')->useCurrent();
        $table->enum('visit_type', ['outpatient', 'emergency', 'follow_up', 'inpatient'])->default('outpatient');
        $table->string('diagnosis_category')->nullable(); // تصنيف عام غير مشفّر للإحصائيات المجمّعة
        $table->text('diagnosis'); // التشخيص التفصيلي (مشفّر)
        $table->text('symptoms')->nullable(); // الأعراض (مشفّر)
        $table->text('treatment_plan')->nullable(); // خطة العلاج (مشفّر)
        $table->text('clinical_notes')->nullable(); // ملاحظات الطبيب (مشفّر)
        $table->timestamps();
        $table->softDeletes();
      });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('medical_visits');
    }
};
