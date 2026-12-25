@extends('layouts.app')
@section('title', $roleTitle . ' - UHR')

@section('content')
<div class="card shadow-sm p-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-primary mb-1">{{ $roleTitle }}</h4>
            <p class="text-muted mb-0">أهلاً بك، <strong>{{ auth()->user()->name }}</strong>. تم التحقق من صلاحياتك بنجاح.</p>
        </div>
        <span class="badge bg-success fs-6">الدور النشط: {{ auth()->user()->role }}</span>
    </div>
    <hr>
    <p class="mb-0 text-secondary">{{ $description }}</p>
</div>
@endsection