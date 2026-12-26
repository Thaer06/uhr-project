<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration
{
    public function up(): void
    {
        // 1. إضافة دور موظف الاستقبال وحقول التحقق من الهاتف ورمز OTP
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('patient', 'receptionist', 'doctor', 'facility_admin', 'health_authority', 'admin') NOT NULL DEFAULT 'patient'");

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('phone_verified_at')->nullable()->after('phone');
            $table->string('otp_code')->nullable()->after('remember_token');
            $table->timestamp('otp_expires_at')->nullable()->after('otp_code');
        });

        // 2. إضافة رقم الملف الطبي الثابت (MRN) وتاريخ إصدار البطاقة النشطة
        Schema::table('patients', function (Blueprint $table) {
            $table->string('mrn', 30)->unique()->nullable()->after('user_id');
            $table->timestamp('card_issued_at')->nullable()->after('uuid');
        });

        // 3. فهرسة التصنيف المرضي ودعم الملحقات التصحيحية بعد 24 ساعة
        Schema::table('medical_visits', function (Blueprint $table) {
            $table->index('diagnosis_category');
            $table->longText('addendums')->nullable()->after('clinical_notes');
        });

        // 4. دعم موافقة المنشأة وتوثيق مبرر التجاوز الطارئ في جدول الصلاحيات
        DB::statement("ALTER TABLE access_permissions MODIFY COLUMN access_method ENUM('pin', 'qr_approval', 'facility_approval', 'emergency_override') NOT NULL DEFAULT 'pin'");

        Schema::table('access_permissions', function (Blueprint $table) {
            $table->text('reason')->nullable()->after('status');
        });

        // 5. تحويل حقول سجل التدقيق إلى LONGTEXT لتخزينها مشفّرة (Encryption at Rest)
        DB::statement("ALTER TABLE audit_logs MODIFY COLUMN old_values LONGTEXT NULL, MODIFY COLUMN new_values LONGTEXT NULL");

        Schema::table('audit_logs', function (Blueprint $table) {
            $table->boolean('is_clinical_change')->default(false)->after('action');
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropColumn('is_clinical_change');
        });

        Schema::table('access_permissions', function (Blueprint $table) {
            $table->dropColumn('reason');
        });

        Schema::table('medical_visits', function (Blueprint $table) {
            $table->dropIndex(['diagnosis_category']);
            $table->dropColumn('addendums');
        });

        Schema::table('patients', function (Blueprint $table) {
            $table->dropColumn(['mrn', 'card_issued_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_verified_at', 'otp_code', 'otp_expires_at']);
        });
    }
};
