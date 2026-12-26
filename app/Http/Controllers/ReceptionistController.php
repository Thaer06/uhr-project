<?php

namespace App\Http\Controllers;

use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

use App\Models\{AuditLog, Patient, User};

class ReceptionistController extends Controller
{
    public function dashboard(Request $request): View
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404, 'حسابك غير مرتبط بمنشأة صحية.');

        $search = trim((string) $request->query('q', ''));

        // جلب البيانات التعريفية وبطاقة QR فقط (عزل تام عن الزيارات والتشخيصات السريرية)
        $patientsQuery = Patient::with('user')->latest();

        if ($search !== '') {
            $patientsQuery->where(function ($query) use ($search) {
                $query->where('mrn', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('national_id', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        $patients = $patientsQuery->paginate(10)->withQueryString();

        // عرض البطاقة النشطة للطباعة فور التسجيل أو إعادة الطباعة أو الاستبدال
        $cardPatientId = session('card_patient_id') ?? $request->query('card');
        $cardPatient = $cardPatientId
            ? Patient::with('user')->find($cardPatientId)
            : null;

        return view('reception.dashboard', compact(
            'facility',
            'patients',
            'search',
            'cardPatient'
        ));
    }

    public function storePatient(Request $request): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'max:20', 'unique:users,national_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8'],
            'access_pin' => ['required', 'digits:4'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'in:male,female'],
            'governorate' => ['required', 'string', 'max:50'],
            'blood_type' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-,unknown'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'chronic_diseases' => ['nullable', 'string', 'max:1000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
            'verify_phone_now' => ['nullable', 'boolean'],
        ], [
            'national_id.unique' => 'رقم الهوية مسجل مسبقاً في النظام.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'access_pin.digits' => 'رمز الحماية (PIN) يجب أن يتكون من 4 أرقام.',
        ]);

        $receptionist = $request->user();
        $phoneVerified = $request->boolean('verify_phone_now');

        $patient = DB::transaction(function () use ($validated, $receptionist, $facility, $phoneVerified, $request) {
            $user = User::create([
                'name' => $validated['name'],
                'national_id' => $validated['national_id'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'phone_verified_at' => $phoneVerified ? now() : null,
                'password' => $validated['password'],
                'role' => 'patient',
                'is_active' => true,
            ]);

            $patient = Patient::create([
                'user_id' => $user->id,
                'access_pin' => $validated['access_pin'],
                'date_of_birth' => $validated['date_of_birth'],
                'gender' => $validated['gender'],
                'governorate' => $validated['governorate'],
                'blood_type' => $validated['blood_type'],
                'allergies' => $validated['allergies'] ?? null,
                'chronic_diseases' => $validated['chronic_diseases'] ?? null,
                'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
                'show_emergency_card' => true,
            ]);

            AuditLog::create([
                'user_id' => $receptionist->id,
                'patient_id' => $patient->id,
                'facility_id' => $facility->id,
                'action' => 'patient_registered_by_reception',
                'is_clinical_change' => false,
                'auditable_type' => Patient::class,
                'auditable_id' => $patient->id,
                'new_values' => [
                    'mrn' => $patient->mrn,
                    'phone_verified' => $phoneVerified,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return $patient;
        });

        return redirect()
            ->route('reception.dashboard')
            ->with('card_patient_id', $patient->id)
            ->with('success', "تم تسجيل المريض وإصدار بطاقة الطوارئ بنجاح. رقم الملف الطبي الثابت (MRN): {$patient->mrn}");
    }

    public function verifyPhone(Request $request, Patient $patient): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404);

        if ($patient->user->phone_verified_at) {
            return back()->with('success', 'رقم هاتف المريض موثّق مسبقاً.');
        }

        $patient->user->update(['phone_verified_at' => now()]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'facility_id' => $facility->id,
            'action' => 'phone_verified_in_person',
            'is_clinical_change' => false,
            'auditable_type' => User::class,
            'auditable_id' => $patient->user_id,
            'new_values' => ['phone' => $patient->user->phone],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', 'تم توثيق رقم هاتف المريض حضورياً بنجاح.');
    }

    public function reprintCard(Request $request, Patient $patient): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404);

        // إعادة طباعة البطاقة التالفة تحافظ على نفس UUID ونفس MRN
        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'facility_id' => $facility->id,
            'action' => 'card_reprinted_damaged',
            'is_clinical_change' => false,
            'auditable_type' => Patient::class,
            'auditable_id' => $patient->id,
            'new_values' => [
                'reason' => 'damaged',
                'mrn' => $patient->mrn,
                'uuid' => $patient->uuid,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('reception.dashboard', ['q' => $request->input('q')])
            ->with('card_patient_id', $patient->id)
            ->with('success', 'تمت تهيئة إعادة طباعة البطاقة التالفة بنفس رمز الـ QR النشط وتوثيق العملية في سجل التدقيق.');
    }

    public function replaceLostCard(Request $request, Patient $patient): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404);

        $validated = $request->validate([
            'reason' => ['required', 'in:lost,stolen'],
        ]);

        $oldUuid = $patient->uuid;
        // إلغاء الرمز السابق فوراً وإصدار UUID جديد مع بقاء MRN ثابتاً
        $newUuid = $patient->revokeAndReissueCard();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'facility_id' => $facility->id,
            'action' => 'card_replaced_lost',
            'is_clinical_change' => false,
            'auditable_type' => Patient::class,
            'auditable_id' => $patient->id,
            'old_values' => ['uuid' => $oldUuid],
            'new_values' => [
                'reason' => $validated['reason'],
                'mrn' => $patient->mrn,
                'uuid' => $newUuid,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()
            ->route('reception.dashboard', ['q' => $request->input('q')])
            ->with('card_patient_id', $patient->id)
            ->with('success', "تم إلغاء البطاقة السابقة نهائياً وإصدار بديل برمز QR جديد مع بقاء رقم الملف الطبي ({$patient->mrn}) ثابتاً.");
    }

    public function resetPin(Request $request, Patient $patient): RedirectResponse
    {
        $facility = $request->user()->facility;
        abort_if(! $facility, 404);

        $validated = $request->validate([
            'new_pin' => ['required', 'digits:4', 'confirmed'],
            'identity_verified' => ['accepted'],
        ], [
            'new_pin.digits' => 'رمز الحماية الجديد يجب أن يتكون من 4 أرقام.',
            'new_pin.confirmed' => 'تأكيد رمز الحماية غير متطابق.',
            'identity_verified.accepted' => 'يجب تأكيد التحقق الحضوري من هوية المريض قبل إعادة ضبط الرمز.',
        ]);

        // إعادة الضبط الحضوري دون كشف الرمز القديم
        $patient->update([
            'access_pin' => $validated['new_pin'],
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'patient_id' => $patient->id,
            'facility_id' => $facility->id,
            'action' => 'pin_reset_in_person',
            'is_clinical_change' => false,
            'auditable_type' => Patient::class,
            'auditable_id' => $patient->id,
            'new_values' => [
                'identity_verified' => true,
                'mrn' => $patient->mrn,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()->with('success', "تمت إعادة ضبط رمز الحماية (PIN) حضورياً للمريض {$patient->user->name} بنجاح وتوثيق العملية.");
    }
}