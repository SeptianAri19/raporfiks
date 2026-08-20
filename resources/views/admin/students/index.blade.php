@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-primary-container p-4 text-on-primary-container" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-lg bg-error-container p-4 text-on-error-container" role="alert">{{ $errors->first() }}</div>
    @endif
    @if(session('import_failures'))
        <div class="mb-4 rounded-lg bg-error-container p-4 text-on-error-container" role="alert">
            <p class="mb-2 font-semibold">Detail data gagal:</p>
            <ul class="list-disc pl-5">
                @foreach(session('import_failures') as $failure)<li>{{ $failure }}</li>@endforeach
            </ul>
        </div>
    @endif

    <div class="toolbar-responsive mb-7 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-on-surface sm:text-4xl">Data Siswa</h1>
            <p class="mt-1 text-sm text-on-surface-variant sm:text-base">Manajemen data dan akun login siswa.</p>
        </div>
        <div class="toolbar-responsive">
            <button type="button" onclick="toggleModal('addStudentModal')" class="admin-btn admin-btn-primary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">person_add</span>
                Tambah Siswa
            </button>
            <button type="button" onclick="toggleModal('importStudentModal')" class="admin-btn admin-btn-secondary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">upload_file</span>
                Import Excel
            </button>
            <a href="{{ route('admin.students.template') }}" class="admin-btn admin-btn-secondary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">download</span>
                Download Template
            </a>
            <a href="{{ route('admin.students.accounts', ['search' => request('search')]) }}" class="admin-btn admin-btn-primary">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">key</span>
                Download Data Akun
            </a>
        </div>
    </div>

    <p class="admin-credential-note mb-4">
        <span class="material-symbols-outlined text-lg text-primary" aria-hidden="true">info</span>
        <span>File data akun berisi kredensial siswa. Simpan dan bagikan dengan aman.</span>
    </p>

    <section class="overflow-hidden rounded-xl border border-outline-variant bg-white" aria-labelledby="student-list-heading">
        <div class="flex flex-col gap-3 border-b border-outline-variant bg-surface-container-low px-4 py-4 sm:px-5 lg:flex-row lg:items-center lg:justify-between">
            <h2 id="student-list-heading" class="text-lg font-semibold text-on-surface">Daftar Siswa</h2>
            <form method="GET" class="toolbar-responsive w-full lg:w-auto">
                <input name="search" value="{{ request('search') }}" placeholder="Nama, NIS, atau email login" class="min-w-0 flex-1 rounded-lg border border-outline-variant bg-white px-3 py-2 text-sm sm:min-w-64">
                <button class="admin-btn admin-btn-primary">Cari</button>
                @if(request('search'))
                    <a href="{{ route('admin.students.index') }}" class="admin-btn admin-btn-secondary">Reset</a>
                @endif
            </form>
        </div>

        <div class="admin-table-wrap table-responsive">
            <table class="admin-table text-left" aria-label="Daftar siswa">
                <thead>
                    <tr>
                        <th class="admin-table-number">No</th>
                        <th>Nama</th>
                        <th>NIS</th>
                        <th>No HP</th>
                        <th>Email Login</th>
                        <th class="admin-table-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($students as $student)
                        <tr>
                            <td class="admin-table-number">{{ ($students->firstItem() ?? 0) + $loop->index }}</td>
                            <td>{{ $student->user->name }}</td>
                            <td>{{ $student->nis }}</td>
                            <td>{{ $student->phone_number }}</td>
                            <td>{{ $student->user->email }}</td>
                            <td class="admin-table-actions">
                                <div class="admin-action-group">
                                    <button type="button" class="admin-icon-action admin-icon-action-edit" data-id="{{ $student->id }}" data-name="{{ $student->user->name }}" data-nis="{{ $student->nis }}" data-phone-number="{{ $student->phone_number }}" onclick="openStudentEdit(this)" aria-label="Edit siswa {{ $student->user->name }}" title="Edit siswa">
                                        <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.students.destroy', $student) }}" onsubmit="return confirm('Yakin ingin menghapus siswa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-icon-action admin-icon-action-delete" aria-label="Hapus siswa {{ $student->user->name }}" title="Hapus siswa">
                                            <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-on-surface-variant">Belum ada data siswa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-outline-variant px-4 py-4 sm:px-5">{{ $students->links() }}</div>
    </section>
</div>

@foreach(['addStudentModal' => 'Tambah Siswa', 'editStudentModal' => 'Edit Siswa'] as $modalId => $title)
    <div id="{{ $modalId }}" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="{{ $modalId }}Title">
        <button type="button" class="fixed inset-0 cursor-default bg-black/30" onclick="toggleModal('{{ $modalId }}')" aria-label="Tutup modal"></button>
        <div class="app-modal-panel relative mx-auto my-6 w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
            <h3 id="{{ $modalId }}Title" class="mb-5 text-xl font-bold">{{ $title }}</h3>
            <form id="{{ $modalId === 'editStudentModal' ? 'editStudentForm' : 'addStudentForm' }}" method="POST" action="{{ $modalId === 'addStudentModal' ? route('admin.students.store') : '' }}" class="space-y-4">
                @csrf
                @if($modalId === 'editStudentModal') @method('PUT') @endif
                <input type="hidden" name="form_context" value="{{ $modalId === 'editStudentModal' ? 'edit' : 'add' }}">
                @if($modalId === 'editStudentModal')
                    <input id="editStudentId" type="hidden" name="student_id">
                @endif
                <div>
                    <label class="mb-1 block text-sm font-semibold">Nama Siswa</label>
                    <input id="{{ $modalId }}Name" name="name" value="{{ old('form_context') === ($modalId === 'editStudentModal' ? 'edit' : 'add') ? old('name') : '' }}" required class="w-full rounded-lg border px-4 py-2">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">NIS</label>
                    <input id="{{ $modalId }}Nis" name="nis" value="{{ old('form_context') === ($modalId === 'editStudentModal' ? 'edit' : 'add') ? old('nis') : '' }}" required class="w-full rounded-lg border px-4 py-2" oninput="updateCredentialPreview('{{ $modalId }}')">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">No HP</label>
                    <input id="{{ $modalId }}PhoneNumber" type="tel" name="phone_number" value="{{ old('form_context') === ($modalId === 'editStudentModal' ? 'edit' : 'add') ? old('phone_number') : '' }}" required maxlength="16" class="w-full rounded-lg border px-4 py-2">
                </div>
                <div class="rounded-lg bg-surface-container-low p-3 text-sm">
                    <p>Email Login: <strong id="{{ $modalId }}Login">-</strong></p>
                    <p class="mt-1 text-xs text-on-surface-variant">Password awal aman dibuat otomatis dan tersedia melalui tombol Data Akun.</p>
                </div>
                @if($modalId === 'editStudentModal')
                    <p class="text-xs leading-5 text-on-surface-variant">Perubahan NIS akan mengubah email login dan mereset password awal. Jika NIS tetap, password tidak berubah.</p>
                @endif
                <div class="app-modal-footer flex flex-col-reverse gap-2 pt-3 sm:flex-row sm:justify-end">
                    <button type="button" onclick="toggleModal('{{ $modalId }}')" class="admin-btn admin-btn-secondary">Batal</button>
                    <button class="admin-btn admin-btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

<div id="importStudentModal" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="importStudentModalTitle">
    <button type="button" class="fixed inset-0 cursor-default bg-black/30" onclick="toggleModal('importStudentModal')" aria-label="Tutup modal"></button>
    <div class="app-modal-panel relative mx-auto my-6 w-full max-w-md rounded-xl bg-white p-5 shadow-xl sm:p-6">
        <h3 id="importStudentModalTitle" class="mb-5 text-xl font-bold">Import Excel Siswa</h3>
        <form method="POST" enctype="multipart/form-data" action="{{ route('admin.students.import') }}" class="space-y-4">
            @csrf
            <input type="file" name="file" accept=".xlsx,.xls" required class="w-full rounded-lg border p-3">
            <p class="text-xs text-on-surface-variant">Gunakan template dengan kolom Nama Siswa, NIS, dan No HP.</p>
            <div class="app-modal-footer flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" onclick="toggleModal('importStudentModal')" class="admin-btn admin-btn-secondary">Batal</button>
                <button class="admin-btn admin-btn-primary">Import</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const studentDomain = '@mimalakbarpandeyan.sch.id';
function toggleModal(id) { document.getElementById(id).classList.toggle('hidden'); }
function updateCredentialPreview(id) {
    const nis = document.getElementById(id + 'Nis').value;
    document.getElementById(id + 'Login').textContent = nis ? nis + studentDomain : '-';
}
function openStudentEdit(button) {
    document.getElementById('editStudentForm').action = @json(url('/admin/students')) + '/' + button.dataset.id;
    document.getElementById('editStudentId').value = button.dataset.id;
    document.getElementById('editStudentModalName').value = button.dataset.name;
    document.getElementById('editStudentModalNis').value = button.dataset.nis;
    document.getElementById('editStudentModalPhoneNumber').value = button.dataset.phoneNumber;
    updateCredentialPreview('editStudentModal');
    toggleModal('editStudentModal');
}

@if($errors->any() && old('form_context') === 'add')
updateCredentialPreview('addStudentModal');
toggleModal('addStudentModal');
@elseif($errors->any() && old('form_context') === 'edit' && old('student_id'))
document.getElementById('editStudentForm').action = @json(url('/admin/students')) + '/' + @json(old('student_id'));
document.getElementById('editStudentId').value = @json(old('student_id'));
updateCredentialPreview('editStudentModal');
toggleModal('editStudentModal');
@endif
</script>
@endpush
