<?php

namespace App\Http\Controllers;

use Illuminate\Http\{RedirectResponse, Request};
use Illuminate\Support\Facades\{Auth, DB, Hash};
use Illuminate\View\View;

use App\Models\{AuditLog, Patient, User};

class AuthController extends Controller
{
    public static function redirectByRole(User $user): RedirectResponse
    {
        return match ($user->role) {
            'patient' => redirect()->route('patient.dashboard'),
            'receptionist' => redirect()->route('reception.dashboard'),
            'doctor' => redirect()->route('doctor.dashboard'),
            'facility_admin' => redirect()->route('facility.dashboard'),
            'health_authority' => redirect()->route('health.dashboard'),
            'admin' => redirect()->route('admin.dashboard'),
            default => redirect()->route('login'),
        };
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'يرجى إدخال البريد الإلكتروني أو رقم الهوية أو رقم الملف الطبي (MRN).',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        $identifier = trim((string) $request->input('login'));
        $user = $this->findUserByIdentifier($identifier);

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            return back()
                ->withErrors(['login' => 'بيانات الدخول غير صحيحة.'])
                ->onlyInput('login');
        }

        if (! $user->is_active) {
            return back()
                ->withErrors(['login' => 'هذا الحساب معطّل حالياً، يرجى مراجعة إدارة المنشأة أو مدير النظام.'])
                ->onlyInput('login');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return self::redirectByRole($user);
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'national_id' => ['required', 'string', 'max:20', 'unique:users,national_id'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'access_pin' => ['required', 'digits:4'],
            'date_of_birth' => ['required', 'date'],
            'gender' => ['required', 'in:male,female'],
            'governorate' => ['required', 'string', 'max:50'],
            'blood_type' => ['required', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-,unknown'],
            'allergies' => ['nullable', 'string', 'max:1000'],
            'chronic_diseases' => ['nullable', 'string', 'max:1000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:20'],
        ], [
            'national_id.unique' => 'رقم الهوية مسجل مسبقاً في النظام.',
            'email.unique' => 'البريد الإلكتروني مستخدم مسبقاً.',
            'phone.required' => 'رقم الهاتف مطلوب للتحقق وتفعيل الاستعادة عبر OTP.',
            'access_pin.digits' => 'رمز الحماية (PIN) يجب أن يتكون من 4 أرقام بالضبط.',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ]);

        $otp = (string) random_int(100000, 999999);

        [$user, $patient] = DB::transaction(function () use ($validated, $otp) {
            $user = User::create([
                'name' => $validated['name'],
                'national_id' => $validated['national_id'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'phone_verified_at' => null,
                'password' => $validated['password'],
                'role' => 'patient',
                'is_active' => true,
                'otp_code' => $otp,
                'otp_expires_at' => now()->addMinutes(10),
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
                'user_id' => $user->id,
                'patient_id' => $patient->id,
                'action' => 'patient_registered',
                'is_clinical_change' => false,
                'auditable_type' => Patient::class,
                'auditable_id' => $patient->id,
                'new_values' => ['mrn' => $patient->mrn, 'method' => 'self_registration'],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return [$user, $patient];
        });

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('patient.dashboard')
            ->with('success', "تم إنشاء ملفك الصحي بنجاح! رقم ملفك الطبي الثابت هو: {$patient->mrn}")
            ->with('simulated_sms', [
                'phone' => $user->phone,
                'code' => $otp,
                'purpose' => 'تأكيد رقم الهاتف لتفعيل استعادة رمز الحماية (صالح لمدة 10 دقائق)',
            ]);
    }

    public function sendPhoneVerificationOtp(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user->phone) {
            return back()->with('error', 'لا يوجد رقم هاتف مسجل في حسابك.');
        }

        $otp = (string) random_int(100000, 999999);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        return back()->with('simulated_sms', [
            'phone' => $user->phone,
            'code' => $otp,
            'purpose' => 'تأكيد رقم الهاتف المسجل (صالح لمدة 10 دقائق)',
        ]);
    }

    public function verifyPhoneOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.digits' => 'رمز التحقق (OTP) يجب أن يتكون من 6 أرقام.',
        ]);

        $user = $request->user();

        if (
            empty($user->otp_code)
            || ! $user->otp_expires_at
            || $user->otp_expires_at->isPast()
            || ! Hash::check($validated['otp'], $user->otp_code)
        ) {
            return back()->with('error', 'رمز التحقق غير صالح أو منتهي الصلاحية.');
        }

        $user->update([
            'phone_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        if ($user->patient) {
            AuditLog::create([
                'user_id' => $user->id,
                'patient_id' => $user->patient->id,
                'action' => 'phone_verified',
                'is_clinical_change' => false,
                'auditable_type' => User::class,
                'auditable_id' => $user->id,
                'new_values' => ['phone' => $user->phone],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        }

        return back()->with('success', 'تم التحقق من رقم هاتفك بنجاح! أصبحت ميزة استعادة رمز الحماية عبر OTP مفعّلة.');
    }

    public function showRecover(): View
    {
        return view('auth.recover');
    }

    public function sendRecoveryOtp(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string'],
            'reset_type' => ['required', 'in:pin,password'],
        ]);

        $user = $this->findUserByIdentifier(trim($validated['identifier']));

        if (! $user) {
            return back()
                ->withErrors(['identifier' => 'لم يتم العثور على حساب مطابق لهذا المعرّف.'])
                ->withInput();
        }

        if ($validated['reset_type'] === 'pin' && ! $user->patient) {
            return back()
                ->withErrors(['identifier' => 'استعادة رمز الحماية (PIN) متاحة لحسابات المرضى فقط.'])
                ->withInput();
        }

        // ضابط FR-08: يمنع إرسال OTP إلى رقم هاتف غير متحقق منه
        if (! $user->phone || ! $user->phone_verified_at) {
            return back()
                ->withErrors(['identifier' => 'لا يمكن إرسال رمز OTP لأن رقم الهاتف المسجل غير متحقق منه. يرجى التوجه لموظف الاستقبال لإعادة الضبط حضورياً.'])
                ->withInput();
        }

        $otp = (string) random_int(100000, 999999);
        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'patient_id' => $user->patient?->id,
            'action' => 'otp_recovery_requested',
            'is_clinical_change' => false,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'new_values' => ['reset_type' => $validated['reset_type'], 'channel' => 'sms_simulation'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return back()
            ->withInput()
            ->with('otp_sent', true)
            ->with('simulated_sms', [
                'phone' => $user->phone,
                'code' => $otp,
                'purpose' => $validated['reset_type'] === 'pin'
                    ? 'استعادة رمز الحماية (PIN) - صالح لمدة 10 دقائق'
                    : 'استعادة كلمة المرور - صالح لمدة 10 دقائق',
            ]);
    }

    public function resetWithOtp(Request $request): RedirectResponse
    {
        $rules = [
            'identifier' => ['required', 'string'],
            'reset_type' => ['required', 'in:pin,password'],
            'otp' => ['required', 'digits:6'],
        ];

        if ($request->input('reset_type') === 'pin') {
            $rules['new_pin'] = ['required', 'digits:4', 'confirmed'];
        } else {
            $rules['new_password'] = ['required', 'string', 'min:8', 'confirmed'];
        }

        $validated = $request->validate($rules, [
            'otp.digits' => 'رمز التحقق (OTP) يجب أن يتكون من 6 أرقام.',
            'new_pin.digits' => 'رمز الحماية الجديد يجب أن يتكون من 4 أرقام.',
            'new_pin.confirmed' => 'تأكيد رمز الحماية غير متطابق.',
            'new_password.min' => 'كلمة المرور الجديدة يجب ألا تقل عن 8 خانات.',
            'new_password.confirmed' => 'تأكيد كلمة المرور غير متطابق.',
        ]);

        $user = $this->findUserByIdentifier(trim($validated['identifier']));

        if (
            ! $user
            || ! $user->phone_verified_at
            || empty($user->otp_code)
            || ! $user->otp_expires_at
            || $user->otp_expires_at->isPast()
            || ! Hash::check($validated['otp'], $user->otp_code)
        ) {
            return back()
                ->withInput()
                ->with('otp_sent', true)
                ->withErrors(['otp' => 'رمز التحقق (OTP) غير صحيح أو منتهي الصلاحية.']);
        }

        if ($validated['reset_type'] === 'pin') {
            if (! $user->patient) {
                return back()->withErrors(['identifier' => 'الحساب لا يملك ملف مريض.']);
            }
            $user->patient->update(['access_pin' => $validated['new_pin']]);
            $action = 'pin_recovered_via_otp';
            $message = 'تمت استعادة رمز الحماية (PIN) بنجاح عبر OTP.';
        } else {
            $user->update(['password' => $validated['new_password']]);
            $action = 'password_recovered_via_otp';
            $message = 'تمت استعادة كلمة المرور بنجاح عبر OTP. يمكنك تسجيل الدخول الآن.';
        }

        // إبطال رمز OTP فوراً بعد الاستخدام (لمرة واحدة فقط)
        $user->update([
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        AuditLog::create([
            'user_id' => $user->id,
            'patient_id' => $user->patient?->id,
            'action' => $action,
            'is_clinical_change' => false,
            'auditable_type' => User::class,
            'auditable_id' => $user->id,
            'new_values' => ['method' => 'otp_sms_simulation'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
        ]);

        return redirect()->route('login')->with('success', $message);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'تم تسجيل الخروج بنجاح.');
    }

    private function findUserByIdentifier(string $identifier): ?User
    {
        return User::where('email', $identifier)
            ->orWhere('national_id', $identifier)
            ->orWhereHas('patient', fn ($query) => $query->where('mrn', $identifier))
            ->first();
    }
}