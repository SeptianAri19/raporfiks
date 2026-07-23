@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-primary-container p-4 text-on-primary-container" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-lg bg-error-container p-4 text-on-error-container" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="toolbar-responsive mb-7 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-on-surface sm:text-4xl">Data Guru</h1>
            <p class="mt-1 text-sm text-on-surface-variant sm:text-base">Manajemen akun guru.</p>
        </div>
        <button type="button" onclick="toggleTeacherModal('addTeacherModal')" class="admin-btn admin-btn-primary self-start sm:self-auto">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">person_add</span>
            Tambah Guru
        </button>
    </div>

    <section class="overflow-hidden rounded-xl border border-outline-variant bg-white" aria-labelledby="teacher-list-heading">
        <div class="flex flex-col gap-3 border-b border-outline-variant bg-surface-container-low px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
            <h2 id="teacher-list-heading" class="text-lg font-semibold text-on-surface">Daftar Guru</h2>
            <form method="GET" class="toolbar-responsive w-full lg:w-auto">
                <input name="search" value="{{ request('search') }}" placeholder="Cari nama atau email" class="min-w-0 flex-1 rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm sm:min-w-64">
                <button class="admin-btn admin-btn-primary">Cari</button>
                @if(request('search'))
                    <a href="{{ route('admin.teachers.index') }}" class="admin-btn admin-btn-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="admin-table-wrap table-responsive">
            <table class="admin-table text-left" aria-label="Daftar guru">
                <thead>
                    <tr>
                        <th class="admin-table-number">No</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>Password</th>
                        <th class="admin-table-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($teachers as $teacher)
                        <tr>
                            <td class="admin-table-number">{{ ($teachers->firstItem() ?? 0) + $loop->index }}</td>
                            <td>{{ $teacher->name }}</td>
                            <td>{{ $teacher->email }}</td>
                            <td>
                                <span class="tracking-widest" title="Password tersimpan sebagai hash dan tidak dapat ditampilkan">••••••••</span>
                                <span class="sr-only">Tersimpan aman</span>
                            </td>
                            <td class="admin-table-actions">
                                <div class="admin-action-group">
                                    <button type="button" class="admin-icon-action admin-icon-action-reset" data-id="{{ $teacher->id }}" data-name="{{ $teacher->name }}" onclick="openTeacherPasswordReset(this)" aria-label="Reset password guru {{ $teacher->name }}" title="Reset password">
                                        <span class="material-symbols-outlined" aria-hidden="true">key</span>
                                    </button>
                                    <button type="button" class="admin-icon-action admin-icon-action-edit" data-id="{{ $teacher->id }}" data-name="{{ $teacher->name }}" data-email="{{ $teacher->email }}" onclick="openTeacherEdit(this)" aria-label="Edit guru {{ $teacher->name }}" title="Edit guru">
                                        <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.teachers.destroy', $teacher) }}" onsubmit="return confirm('Yakin ingin menghapus guru ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-icon-action admin-icon-action-delete" aria-label="Hapus guru {{ $teacher->name }}" title="Hapus guru">
                                            <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-10 text-center text-on-surface-variant">Belum ada data guru.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-outline-variant px-4 py-4 sm:px-5">{{ $teachers->links() }}</div>
    </section>
</div>

@foreach(['addTeacherModal' => 'Tambah Guru', 'editTeacherModal' => 'Edit Guru'] as $modalId => $title)
    <div id="{{ $modalId }}" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}Title">
        <button type="button" class="fixed inset-0 cursor-default bg-black/30" onclick="toggleTeacherModal('{{ $modalId }}')" aria-label="Tutup modal"></button>
        <div class="app-modal-panel relative mx-auto my-6 w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <h3 id="{{ $modalId }}Title" class="mb-5 text-xl font-bold">{{ $title }}</h3>
            <form id="{{ $modalId === 'editTeacherModal' ? 'editTeacherForm' : 'addTeacherForm' }}" method="POST" action="{{ $modalId === 'addTeacherModal' ? route('admin.teachers.store') : '' }}" class="space-y-4">
                @csrf
                @if($modalId === 'editTeacherModal') @method('PUT') @endif
                <div>
                    <label class="mb-1 block text-sm font-semibold">Nama Guru</label>
                    <input id="{{ $modalId }}Name" name="name" required class="w-full rounded-lg border px-4 py-2">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Email</label>
                    <input id="{{ $modalId }}Email" type="email" name="email" required class="w-full rounded-lg border px-4 py-2">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Password {{ $modalId === 'editTeacherModal' ? '(opsional)' : '' }}</label>
                    <input type="password" name="password" {{ $modalId === 'addTeacherModal' ? 'required' : '' }} minlength="8" class="w-full rounded-lg border px-4 py-2">
                    @if($modalId === 'editTeacherModal')
                        <p class="mt-1 text-xs text-on-surface-variant">Kosongkan jika tidak ingin mengganti password.</p>
                    @endif
                </div>
                <div class="app-modal-footer flex flex-col-reverse gap-2 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" onclick="toggleTeacherModal('{{ $modalId }}')" class="admin-btn admin-btn-secondary">Batal</button>
                    <button class="admin-btn admin-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<div id="resetTeacherPasswordModal" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="resetTeacherPasswordModalTitle">
    <button type="button" class="fixed inset-0 cursor-default bg-black/30" onclick="toggleTeacherModal('resetTeacherPasswordModal')" aria-label="Tutup modal"></button>
    <div class="app-modal-panel relative mx-auto my-6 w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
        <h3 id="resetTeacherPasswordModalTitle" class="text-xl font-bold">Reset Password Guru</h3>
        <p class="mt-1 text-sm text-on-surface-variant">Buat password baru untuk <strong id="resetTeacherName" class="font-semibold text-on-surface"></strong>.</p>
        <form id="resetTeacherPasswordForm" method="POST" action="" class="mt-5 space-y-4">
            @csrf
            @method('PATCH')
            <input id="resetTeacherId" type="hidden" name="teacher_id" value="{{ old('teacher_id') }}">
            @if($errors->resetPassword->any())
                <div class="rounded-lg bg-error-container p-3 text-sm text-on-error-container" role="alert">{{ $errors->resetPassword->first() }}</div>
            @endif
            <div>
                <label for="resetTeacherPassword" class="mb-1 block text-sm font-semibold">Password Baru</label>
                <input id="resetTeacherPassword" type="password" name="password" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border px-4 py-2">
            </div>
            <div>
                <label for="resetTeacherPasswordConfirmation" class="mb-1 block text-sm font-semibold">Konfirmasi Password Baru</label>
                <input id="resetTeacherPasswordConfirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" class="w-full rounded-lg border px-4 py-2">
            </div>
            <div class="app-modal-footer flex flex-col-reverse gap-2 pt-3 sm:flex-row sm:justify-end">
                <button type="button" onclick="toggleTeacherModal('resetTeacherPasswordModal')" class="admin-btn admin-btn-secondary">Batal</button>
                <button class="admin-btn admin-btn-primary">Reset Password</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
function toggleTeacherModal(id) { document.getElementById(id).classList.toggle('hidden'); }
function openTeacherEdit(button) {
    document.getElementById('editTeacherForm').action = @json(url('/admin/teachers')) + '/' + button.dataset.id;
    document.getElementById('editTeacherModalName').value = button.dataset.name;
    document.getElementById('editTeacherModalEmail').value = button.dataset.email;
    toggleTeacherModal('editTeacherModal');
}
function openTeacherPasswordReset(button) {
    const form = document.getElementById('resetTeacherPasswordForm');
    form.action = @json(url('/admin/teachers')) + '/' + button.dataset.id + '/password';
    document.getElementById('resetTeacherId').value = button.dataset.id;
    document.getElementById('resetTeacherName').textContent = button.dataset.name;
    toggleTeacherModal('resetTeacherPasswordModal');
    document.getElementById('resetTeacherPassword').focus();
}

@if($errors->resetPassword->any() && old('teacher_id'))
document.addEventListener('DOMContentLoaded', () => {
    const button = document.querySelector('[onclick="openTeacherPasswordReset(this)"][data-id="{{ old('teacher_id') }}"]');
    if (button) openTeacherPasswordReset(button);
});
@endif
</script>
@endpush
