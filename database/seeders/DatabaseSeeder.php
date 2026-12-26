<?php

namespace Database\Seeders;

use App\Models\AccessPermission;
use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\MedicalVisit;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. المنشآت الصحية
        $shifa = Facility::create([
            'name' => 'مجمع الشفاء الطبي',
            'type' => 'hospital',
            'governorate' => 'غزة',
            'address' => 'شارع الوحدة، مدينة غزة',
            'phone' => '08-2829100',
            'is_active' => true,
        ]);

        $aqsa = Facility::create([
            'name' => 'مستشفى شهداء الأقصى',
            'type' => 'hospital',
            'governorate' => 'الوسطى',
            'address' => 'دير البلح، المحافظة الوسطى',
            'phone' => '08-2531111',
            'is_active' => true,
        ]);

        $rimal = Facility::create([
            'name' => 'عيادة الرمال المركزية',
            'type' => 'clinic',
            'governorate' => 'غزة',
            'address' => 'حي الرمال، غزة',
            'phone' => '08-2864200',
            'is_active' => true,
        ]);

        $khanyounisPoint = Facility::create([
            'name' => 'النقطة الطبية الميدانية - خانيونس',
            'type' => 'medical_point',
            'governorate' => 'خانيونس',
            'address' => 'المواصي، غرب خانيونس',
            'phone' => '059-9112233',
            'is_active' => true,
        ]);

        // 2. حسابات الأدوار الستة (كلمة المرور للجميع: 12345678)
        User::create([
            'name' => 'مدير النظام العام',
            'national_id' => '900000001',
            'email' => 'admin@uhr.ps',
            'phone' => '0599000001',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'admin',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'ممثل وزارة الصحة',
            'national_id' => '900000002',
            'email' => 'health@uhr.ps',
            'phone' => '0599000002',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'health_authority',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'إدارة مجمع الشفاء',
            'national_id' => '900000003',
            'email' => 'facility@uhr.ps',
            'phone' => '0599000003',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'facility_admin',
            'facility_id' => $shifa->id,
            'is_active' => true,
        ]);

        User::create([
            'name' => 'أحمد علاء (موظف الاستقبال)',
            'national_id' => '900000006',
            'email' => 'reception@uhr.ps',
            'phone' => '0599000006',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'receptionist',
            'facility_id' => $shifa->id,
            'is_active' => true,
        ]);

        $doctor1 = User::create([
            'name' => 'د. أحمد محمد النجار',
            'national_id' => '900000004',
            'email' => 'doctor@uhr.ps',
            'phone' => '0599000004',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'doctor',
            'facility_id' => $shifa->id,
            'specialization' => 'باطنة وأمراض مزمنة',
            'license_number' => 'MED-GZ-1024',
            'is_active' => true,
        ]);

        $doctor2 = User::create([
            'name' => 'د. سارة خالد الأسطل',
            'national_id' => '900000005',
            'email' => 'doctor2@uhr.ps',
            'phone' => '0599000005',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'doctor',
            'facility_id' => $aqsa->id,
            'specialization' => 'طوارئ وطب عام',
            'license_number' => 'MED-MD-2048',
            'is_active' => true,
        ]);

        $patientUser1 = User::create([
            'name' => 'محمود سامي أبو عودة',
            'national_id' => '401234567',
            'email' => 'patient@uhr.ps',
            'phone' => '0599111111',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'patient',
            'is_active' => true,
        ]);

        $patientUser2 = User::create([
            'name' => 'فاطمة حسن المصري',
            'national_id' => '402345678',
            'email' => 'patient2@uhr.ps',
            'phone' => '0599222222',
            'phone_verified_at' => now(),
            'password' => '12345678',
            'role' => 'patient',
            'is_active' => true,
        ]);

        // 3. ملفات المرضى (MRN ثابت + UUID للبطاقة النشطة + PIN: 1234)
        $patient1 = Patient::create([
            'user_id' => $patientUser1->id,
            'mrn' => 'UHR-2026-100001',
            'access_pin' => '1234',
            'date_of_birth' => '1988-05-14',
            'gender' => 'male',
            'governorate' => 'غزة',
            'blood_type' => 'O+',
            'allergies' => 'حساسية شديدة من البنسلين (Penicillin)',
            'chronic_diseases' => 'السكري من النوع الثاني، ارتفاع ضغط الدم',
            'emergency_contact_name' => 'سامي أبو عودة (الأب)',
            'emergency_contact_phone' => '0599333444',
            'show_emergency_card' => true,
        ]);

        $patient2 = Patient::create([
            'user_id' => $patientUser2->id,
            'mrn' => 'UHR-2026-100002',
            'access_pin' => '1234',
            'date_of_birth' => '1995-11-20',
            'gender' => 'female',
            'governorate' => 'الوسطى',
            'blood_type' => 'A+',
            'allergies' => 'لا توجد حساسية معروفة',
            'chronic_diseases' => 'ربو قصبي مزمن',
            'emergency_contact_name' => 'حسن المصري (الأخ)',
            'emergency_contact_phone' => '0599555666',
            'show_emergency_card' => true,
        ]);

        // 4. الأدوية
        Medication::create([
            'name' => 'الأنسولين المائي (Insulin)',
            'generic_name' => 'Human Insulin',
            'category' => 'أدوية السكري',
            'dosage_form' => 'حقن',
            'availability_status' => 'out_of_stock',
        ]);

        $metformin = Medication::create([
            'name' => 'ميتفورمين 850 ملغ (Metformin)',
            'generic_name' => 'Metformin HCl',
            'category' => 'أدوية السكري',
            'dosage_form' => 'أقراص',
            'availability_status' => 'low_stock',
        ]);

        $amlodipine = Medication::create([
            'name' => 'أملوديبين 5 ملغ (Amlodipine)',
            'generic_name' => 'Amlodipine Besylate',
            'category' => 'أدوية الضغط',
            'dosage_form' => 'أقراص',
            'availability_status' => 'available',
        ]);

        $ventolin = Medication::create([
            'name' => 'بخاخ فنتولين (Salbutamol)',
            'generic_name' => 'Salbutamol',
            'category' => 'أدوية الجهاز التنفسي',
            'dosage_form' => 'بخاخ استنشاق',
            'availability_status' => 'out_of_stock',
        ]);

        Medication::create([
            'name' => 'أموكلان 1 جم (Augmentin)',
            'generic_name' => 'Amoxicillin / Clavulanate',
            'category' => 'مضادات حيوية',
            'dosage_form' => 'أقراص',
            'availability_status' => 'low_stock',
        ]);

        // 5. الزيارات الطبية:
        // - زيارة قديمة (> 24 ساعة) لاختبار منع التعديل المباشر وإتاحة الملحق التصحيحي فقط
        $oldVisit = new MedicalVisit([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'facility_id' => $shifa->id,
            'visit_date' => now()->subDays(5),
            'visit_type' => 'follow_up',
            'diagnosis_category' => 'أمراض مزمنة - سكري وضغط',
            'diagnosis' => 'ارتفاع غير منتظم في سكر الدم التراكمي (HbA1c: 8.4%) مع ضغط 145/90.',
            'symptoms' => 'صداع متكرر، إرهاق، وعطش شديد.',
            'treatment_plan' => 'الاستمرار على منظم السكر وضبط جرعة الضغط مع متابعة بعد أسبوعين.',
            'clinical_notes' => 'تم تنبيه المريض على تجنب البنسلين.',
        ]);
        $oldVisit->created_at = now()->subDays(5);
        $oldVisit->updated_at = now()->subDays(5);
        $oldVisit->save();

        // - زيارة حديثة (< 24 ساعة) لاختبار التعديل المباشر وتشفير Audit Log
        $recentVisit = MedicalVisit::create([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'facility_id' => $shifa->id,
            'visit_date' => now()->subHours(2),
            'visit_type' => 'outpatient',
            'diagnosis_category' => 'أمراض مزمنة - سكري وضغط',
            'diagnosis' => 'مراجعة لضبط ضغط الدم؛ القراءة الحالية 135/85.',
            'symptoms' => 'تحسن ملحوظ في الصداع.',
            'treatment_plan' => 'الاستمرار على نفس الجرعات الحالية.',
            'clinical_notes' => 'زيارة حديثة قابلة للتعديل خلال 24 ساعة.',
        ]);

        // - استكمال 4 حالات "أمراض مزمنة" (أقل من 5 -> تُخفى في لوحة الجهة الصحية)
        for ($i = 1; $i <= 2; $i++) {
            MedicalVisit::create([
                'patient_id' => $patient2->id,
                'doctor_id' => $doctor1->id,
                'facility_id' => $rimal->id,
                'visit_date' => now()->subDays($i + 1),
                'visit_type' => 'follow_up',
                'diagnosis_category' => 'أمراض مزمنة - سكري وضغط',
                'diagnosis' => 'فحص دوري لضغط الدم والسكر الصائم.',
                'symptoms' => 'دوار خفيف.',
                'treatment_plan' => 'تنظيم الغذاء والمتابعة.',
            ]);
        }

        // - إنشاء 5 حالات "التهابات تنفسية" (5 حالات -> تظهر في لوحة الجهة الصحية)
        $respVisit = null;
        for ($i = 1; $i <= 5; $i++) {
            $respVisit = MedicalVisit::create([
                'patient_id' => $i % 2 === 0 ? $patient1->id : $patient2->id,
                'doctor_id' => $doctor2->id,
                'facility_id' => $i <= 3 ? $aqsa->id : $khanyounisPoint->id,
                'visit_date' => now()->subDays($i),
                'visit_type' => $i === 1 ? 'emergency' : 'outpatient',
                'diagnosis_category' => 'التهابات تنفسية',
                'diagnosis' => 'التهاب حاد في الشعب الهوائية ونوبة ضيق تنفس.',
                'symptoms' => 'سعال وأزيز في الصدر.',
                'treatment_plan' => 'تبخيرة وموسع شعب هوائية.',
            ]);
        }

        // 6. الوصفات
        Prescription::create([
            'medical_visit_id' => $oldVisit->id,
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'medication_id' => $metformin->id,
            'dosage' => '850 ملغ',
            'frequency' => 'مرتين يومياً بعد الأكل',
            'duration' => '30 يوماً',
            'instructions' => 'عدم إيقاف الدواء دون استشارة الطبيب',
            'status' => 'active',
        ]);

        Prescription::create([
            'medical_visit_id' => $oldVisit->id,
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'medication_id' => $amlodipine->id,
            'dosage' => '5 ملغ',
            'frequency' => 'مرة واحدة صباحاً',
            'duration' => '30 يوماً',
            'instructions' => 'قياس الضغط كل يومين',
            'status' => 'dispensed',
        ]);

        Prescription::create([
            'medical_visit_id' => $respVisit->id,
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor2->id,
            'medication_id' => $ventolin->id,
            'dosage' => 'بختان',
            'frequency' => 'عند اللزوم',
            'duration' => '30 يوماً',
            'instructions' => 'الاستخدام فور الشعور بضيق التنفس',
            'status' => 'active',
        ]);

        // 7. صلاحيات وصول (نشطة للمريض الأول + منتهية للمريضة الثانية لاختبار رفض المنتهية)
        AccessPermission::create([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'facility_id' => $shifa->id,
            'access_method' => 'pin',
            'status' => 'approved',
            'granted_at' => now()->subHours(2),
            'expires_at' => now()->addHours(22),
        ]);

        AccessPermission::create([
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor1->id,
            'facility_id' => $shifa->id,
            'access_method' => 'pin',
            'status' => 'approved',
            'granted_at' => now()->subDays(2),
            'expires_at' => now()->subDay(),
        ]);

        // 8. سجل تدقيق أولي (مشفّر تلقائياً)
        AuditLog::create([
            'user_id' => $doctor1->id,
            'patient_id' => $patient1->id,
            'facility_id' => $shifa->id,
            'action' => 'created_visit',
            'is_clinical_change' => false,
            'auditable_type' => MedicalVisit::class,
            'auditable_id' => $recentVisit->id,
            'new_values' => ['visit_type' => 'outpatient', 'diagnosis_category' => 'أمراض مزمنة - سكري وضغط'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'UHR Seeder',
        ]);
    }
}