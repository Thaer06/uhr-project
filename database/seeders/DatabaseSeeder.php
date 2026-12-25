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
        // 1. إنشاء المنشآت الصحية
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

        // 2. إنشاء حسابات المستخدمين للأدوار الخمسة (كلمة المرور للجميع: 12345678)
        $admin = User::create([
            'name' => 'مدير النظام العام',
            'national_id' => '900000001',
            'email' => 'admin@uhr.ps',
            'phone' => '0599000001',
            'password' => '12345678',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $healthAuth = User::create([
            'name' => 'ممثل وزارة الصحة',
            'national_id' => '900000002',
            'email' => 'health@uhr.ps',
            'phone' => '0599000002',
            'password' => '12345678',
            'role' => 'health_authority',
            'is_active' => true,
        ]);

        $facilityAdmin = User::create([
            'name' => 'إدارة مجمع الشفاء',
            'national_id' => '900000003',
            'email' => 'facility@uhr.ps',
            'phone' => '0599000003',
            'password' => '12345678',
            'role' => 'facility_admin',
            'facility_id' => $shifa->id,
            'is_active' => true,
        ]);

        $doctor1 = User::create([
            'name' => 'د. أحمد محمد النجار',
            'national_id' => '900000004',
            'email' => 'doctor@uhr.ps',
            'phone' => '0599000004',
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
            'password' => '12345678',
            'role' => 'patient',
            'is_active' => true,
        ]);

        $patientUser2 = User::create([
            'name' => 'فاطمة حسن المصري',
            'national_id' => '402345678',
            'email' => 'patient2@uhr.ps',
            'phone' => '0599222222',
            'password' => '12345678',
            'role' => 'patient',
            'is_active' => true,
        ]);

        // 3. إنشاء ملفات المرضى (الـ UUID يتولد تلقائياً والـ PIN مشفر: 1234)
        $patient1 = Patient::create([
            'user_id' => $patientUser1->id,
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

        // 4. إنشاء قائمة الأدوية بحالات توفر مختلفة (لإظهار مؤشر النقص)
        $insulin = Medication::create([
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

        $amoxicillin = Medication::create([
            'name' => 'أموكلان 1 جم (Augmentin)',
            'generic_name' => 'Amoxicillin / Clavulanate',
            'category' => 'مضادات حيوية',
            'dosage_form' => 'أقراص',
            'availability_status' => 'low_stock',
        ]);

        // 5. إنشاء زيارات طبية مشفّرة بتصنيفات عامة للإحصائيات
        $visit1 = MedicalVisit::create([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'facility_id' => $shifa->id,
            'visit_date' => now()->subDays(10),
            'visit_type' => 'follow_up',
            'diagnosis_category' => 'أمراض مزمنة - سكري وضغط',
            'diagnosis' => 'ارتفاع غير منتظم في سكر الدم التراكمي (HbA1c: 8.4%) مع ضغط 145/90.',
            'symptoms' => 'صداع متكرر، إرهاق، وعطش شديد.',
            'treatment_plan' => 'الاستمرار على منظم السكر وضبط جرعة الضغط مع متابعة بعد أسبوعين.',
            'clinical_notes' => 'تم تنبيه المريض على تجنب أي مضاد حيوي يحتوي على البنسلين.',
        ]);

        $visit2 = MedicalVisit::create([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor2->id,
            'facility_id' => $khanyounisPoint->id,
            'visit_date' => now()->subDays(2),
            'visit_type' => 'emergency',
            'diagnosis_category' => 'التهابات تنفسية',
            'diagnosis' => 'التهاب حاد في الشعب الهوائية نتيجة التعرض للغبار والدخان.',
            'symptoms' => 'سعال شديد وضيق بسيط في التنفس بدون حرارة.',
            'treatment_plan' => 'تبخيرة فورية وموسع شعب مع راحة وسوائل دافئة.',
            'clinical_notes' => 'حالة مستقرة عند الخروج.',
        ]);

        $visit3 = MedicalVisit::create([
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor2->id,
            'facility_id' => $aqsa->id,
            'visit_date' => now()->subDays(5),
            'visit_type' => 'outpatient',
            'diagnosis_category' => 'التهابات تنفسية',
            'diagnosis' => 'نوبة ربو متوسطة الشدة.',
            'symptoms' => 'أزيز في الصدر وصعوبة في التنفس ليلاً.',
            'treatment_plan' => 'استخدام بخاخ الفنتولين عند اللزوم ومراجعة العيادة أسبوعياً.',
            'clinical_notes' => 'المريضة تعاني من صعوبة في توفر البخاخ في المنطقة.',
        ]);

        // 6. إنشاء الوصفات الطبية
        Prescription::create([
            'medical_visit_id' => $visit1->id,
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
            'medical_visit_id' => $visit1->id,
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
            'medical_visit_id' => $visit3->id,
            'patient_id' => $patient2->id,
            'doctor_id' => $doctor2->id,
            'medication_id' => $ventolin->id,
            'dosage' => 'بختان',
            'frequency' => 'عند اللزوم',
            'duration' => '30 يوماً',
            'instructions' => 'الاستخدام فور الشعور بضيق التنفس',
            'status' => 'active',
        ]);

        // 7. صلاحية وصول نشطة للطبيب على ملف المريض الأول
        AccessPermission::create([
            'patient_id' => $patient1->id,
            'doctor_id' => $doctor1->id,
            'facility_id' => $shifa->id,
            'access_method' => 'pin',
            'status' => 'approved',
            'granted_at' => now()->subHours(2),
            'expires_at' => now()->addHours(24),
        ]);

        // 8. سجل تدقيق تجريبي
        AuditLog::create([
            'user_id' => $doctor1->id,
            'patient_id' => $patient1->id,
            'facility_id' => $shifa->id,
            'action' => 'created_visit',
            'auditable_type' => MedicalVisit::class,
            'auditable_id' => $visit1->id,
            'new_values' => ['visit_type' => 'follow_up', 'diagnosis_category' => 'أمراض مزمنة - سكري وضغط'],
            'ip_address' => '127.0.0.1',
            'user_agent' => 'UHR Seeder',
        ]);
    }
}