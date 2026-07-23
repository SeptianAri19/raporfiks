@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-3xl p-4 sm:p-6 lg:p-10">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-on-surface mb-2 sm:text-4xl">Edit Guru</h1>
        <p class="text-base text-on-surface-variant">Perbarui profil guru dan akun login.</p>
    </div>

    @include('admin.teachers.partials.form', [
        'action' => route('admin.teachers.update', $teacher),
        'method' => 'PUT',
        'teacher' => $teacher,
    ])
</div>
@endsection
