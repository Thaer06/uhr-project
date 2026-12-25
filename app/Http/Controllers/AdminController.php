<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Facility;
use App\Models\MedicalVisit;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $stats = [
            'facilities' => Facility::count(),
            'users' => User::count(),
            'patients' => Patient::count(),
            'visits' => MedicalVisit::count(),
            'logs' => AuditLog::count(),
        ];

        $facilities = Facility::withCount('users')->latest()->get();
        $users = User::with('facility')->latest()->get();
        $auditLogs = AuditLog::with(['user', 'facility', 'patient.user'])
            ->latest()
            ->take(40)
            ->get();

        return view('admin.dashboard', compact('stats', 'facilities', 'users', 'auditLogs'));
    }

    public function storeFacility(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:hospital,clinic,pharmacy,medical_point'],
            'governorate' => ['required', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
        ]);

        Facility::create([
            ...$validated,
            'is_active' => true,
        ]);

        return back()->with('success', 'تمت إضافة المنشأة الصحية الجديدة بنجاح.');
    }

    public function toggleFacility(Facility $facility): RedirectResponse
    {
        $facility->update(['is_active' => ! $facility->is_active]);

        return back()->with('success', 'تم تحديث حالة المنشأة بنجاح.');
    }

    public function toggleUser(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'لا يمكنك تعطيل حسابك الشخصي.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'تم تحديث حالة المستخدم بنجاح.');
    }
}