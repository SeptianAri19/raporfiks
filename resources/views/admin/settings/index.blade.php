@extends('layouts.app')

@section('title', 'Pengaturan')

@section('content')
@php
    $primaryButton = 'settings-primary-action admin-btn admin-btn-primary';
    $secondaryButton = 'admin-btn admin-btn-secondary';
    $editButton = 'settings-edit-action admin-icon-action admin-icon-action-edit';
    $deleteButton = 'settings-delete-action admin-icon-action admin-icon-action-delete';

    $academicYearOldInput = [
        'id' => old('academic_year_id'),
        'name' => old('academic_year'),
        'updateUrl' => old('academic_year_id')
            ? route('admin.settings.academic-years.update', old('academic_year_id'))
            : null,
    ];

    $periodLookup = $periods
        ->groupBy('academic_year')
        ->map(fn ($yearPeriods) => $yearPeriods->pluck('id', 'semester'));
    $classAssignmentData = $classAssignments->mapWithKeys(fn ($item) => [
        $item->id => [
            'id' => $item->id,
            'period' => $item->academic_period_id,
            'year' => $item->academicPeriod->academic_year,
            'semester' => $item->academicPeriod->semester,
            'name' => $item->class_name,
            'teacher' => $item->homeroom_teacher_id,
            'updateUrl' => route('admin.settings.classes.update', $item),
        ],
    ]);
    $classOldInput = [
        'id' => old('class_assignment_id'),
        'period' => old('academic_period_id'),
        'year' => old('academic_year'),
        'semester' => old('semester'),
        'name' => old('class_name'),
        'teacher' => old('homeroom_teacher_id'),
    ];
@endphp

<div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    @if(session('success'))
        <div class="mb-5 rounded-xl border border-primary/20 bg-primary/10 p-4 text-sm font-semibold text-on-primary-container" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-5 rounded-xl border border-error/20 bg-error-container p-4 text-sm font-semibold text-on-error-container" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-7">
        <p class="text-sm font-semibold text-primary">Administrasi Madrasah</p>
        <h1 class="mt-1 text-3xl font-bold text-on-surface sm:text-4xl">Pengaturan</h1>
    </div>

    <form id="settingsForm" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <section class="overflow-hidden rounded-2xl border border-outline-variant bg-white shadow-sm" aria-labelledby="academic-period-heading">
            <div class="border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <h2 id="academic-period-heading" class="text-lg font-bold text-on-surface">Tahun Ajaran dan Periode Aktif</h2>
                    <p class="mt-1 text-sm text-on-surface-variant">Kelola master Tahun Ajaran dan tentukan satu kombinasi periode sebagai default.</p>
                </div>
            </div>

            <div class="grid gap-6 p-5 sm:p-6 lg:grid-cols-2">
                <div class="min-w-0">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h3 class="text-sm font-bold text-on-surface">Daftar Tahun Ajaran</h3>
                        <button type="button" id="academicYearCreateButton" data-open-academic-year-modal data-academic-year-mode="create" class="{{ $primaryButton }}">
                            <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span>
                            Tambah Tahun Ajaran
                        </button>
                    </div>
                    <div class="admin-table-wrap table-responsive mt-3 rounded-xl" id="academicYearList">
                        <table class="admin-table min-w-[390px] text-left" aria-label="Daftar tahun ajaran">
                            <thead>
                                <tr>
                                    <th>Tahun Ajaran</th>
                                    <th class="admin-table-actions">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($academicYearRecords as $record)
                                    <tr>
                                        <td>{{ $record['academic_year'] }}</td>
                                        <td class="admin-table-actions">
                                            <div class="admin-action-group">
                                                <button type="button" class="academic-year-edit-action {{ $editButton }}" data-open-academic-year-modal data-academic-year-mode="edit" data-academic-year-id="{{ $record['id'] }}" data-academic-year-value="{{ $record['academic_year'] }}" data-academic-year-update-url="{{ route('admin.settings.academic-years.update', $record['id']) }}" aria-label="Edit tahun ajaran {{ $record['academic_year'] }}" title="Edit tahun ajaran">
                                                    <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                                </button>
                                                <button type="submit" form="deleteAcademicYear{{ $record['id'] }}" class="academic-year-delete-action {{ $deleteButton }}" onclick="return confirm('Yakin ingin menghapus tahun ajaran ini?')" aria-label="Hapus tahun ajaran {{ $record['academic_year'] }}" title="Hapus tahun ajaran">
                                                    <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="px-4 py-6 text-center text-on-surface-variant">Belum ada tahun ajaran.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <label class="min-w-0 block">
                    <span class="text-sm font-bold text-on-surface">Periode Aktif</span>
                    <select name="active_period_id" class="mt-3 w-full rounded-lg border-outline-variant px-3 py-2.5 text-sm focus:border-primary focus:ring-primary">
                        <option value="">Belum ditentukan</option>
                        @foreach($periods as $period)
                            <option value="{{ $period->id }}" data-report-date="{{ $period->report_date?->toDateString() ?? '' }}" @selected((string) old('active_period_id', $period->is_active ? $period->id : '') === (string) $period->id)>
                                {{ $period->academic_year }} — {{ $period->semester }}
                            </option>
                        @endforeach
                    </select>
                    <span class="mt-2 block text-xs leading-5 text-on-surface-variant">Periode aktif menjadi pilihan default untuk input baru dan tidak mengubah riwayat.</span>
                </label>

                @php
                    $selectedPeriodForDate = $periods->firstWhere('id', (int) old('active_period_id', $periods->firstWhere('is_active', true)?->id));
                @endphp
                <label class="mt-4 block max-w-md">
                    <span class="text-sm font-semibold">Tanggal Pengesahan Rapor (Periode Terpilih)</span>
                    <input
                        id="period_report_date"
                        type="date"
                        name="report_date"
                        value="{{ old('report_date', $selectedPeriodForDate?->report_date?->toDateString() ?? '') }}"
                        class="mt-1.5 w-full rounded-lg border-outline-variant bg-white px-3 py-2.5 focus:border-primary focus:ring-primary"
                    >
                    <span class="mt-2 block text-xs leading-5 text-on-surface-variant">Tanggal resmi yang dicetak pada bagian pengesahan PDF rapor (Boyolali, ...) khusus untuk periode ini.</span>
                </label>
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const periodSelect = document.querySelector('select[name="active_period_id"]');
                        const reportDateInput = document.getElementById('period_report_date');
                        if (!periodSelect || !reportDateInput) return;
                        periodSelect.addEventListener('change', () => {
                            const selected = periodSelect.options[periodSelect.selectedIndex];
                            reportDateInput.value = selected?.dataset.reportDate || '';
                        });
                    });
                </script>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-outline-variant bg-white shadow-sm" aria-labelledby="school-identity-heading">
            <div class="border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
                <h2 id="school-identity-heading" class="text-lg font-bold text-on-surface">Identitas dan Kop Sekolah</h2>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <label class="block">
                    <span class="text-sm font-semibold">Nama Sekolah</span>
                    <input name="nama_sekolah" value="{{ old('nama_sekolah', $settings['nama_sekolah'] ?? '') }}" maxlength="150" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Telepon</span>
                    <input name="telepon_sekolah" value="{{ old('telepon_sekolah', $settings['telepon_sekolah'] ?? '') }}" maxlength="50" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-sm font-semibold">Alamat</span>
                    <textarea name="alamat_sekolah" maxlength="500" rows="3" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">{{ old('alamat_sekolah', $settings['alamat_sekolah'] ?? '') }}</textarea>
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Email</span>
                    <input type="email" name="email_sekolah" value="{{ old('email_sekolah', $settings['email_sekolah'] ?? '') }}" maxlength="150" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Website</span>
                    <input name="website_sekolah" value="{{ old('website_sekolah', $settings['website_sekolah'] ?? '') }}" maxlength="150" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                </label>
                <label class="block sm:col-span-2">
                    <span class="text-sm font-semibold">Logo Sekolah</span>
                    <input type="file" name="logo_sekolah" accept="image/png,image/jpeg" class="mt-1.5 block w-full rounded-lg border border-outline-variant bg-white px-3 py-2.5 text-sm file:mr-4 file:rounded-md file:border-0 file:bg-primary/10 file:px-3 file:py-2 file:font-semibold file:text-primary">
                    <span class="mt-2 block text-xs text-on-surface-variant">PNG/JPG maksimal 2 MB. Logo tersimpan tetap digunakan jika tidak memilih file baru.</span>
                    @if(filled($settings['logo_sekolah'] ?? null))
                        <span class="mt-1 block text-xs font-semibold text-primary">Logo tersimpan: {{ basename($settings['logo_sekolah']) }}</span>
                    @endif
                </label>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-outline-variant bg-white shadow-sm" aria-labelledby="class-assignment-heading">
            <div class="flex flex-col gap-3 border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                <div>
                    <h2 id="class-assignment-heading" class="text-lg font-bold text-on-surface">Kelas dan Wali Kelas</h2>
                    <p class="mt-1 text-sm text-on-surface-variant">Atur satu wali kelas untuk setiap kelas pada periode tertentu.</p>
                </div>
                <button type="button" id="openClassAssignmentModal" data-open-class-modal class="{{ $primaryButton }}" onclick="openClassModal()">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span>
                    Tambah Kelas
                </button>
            </div>

            <div class="admin-table-wrap table-responsive">
                <table class="admin-table min-w-[720px] text-left" aria-label="Daftar kelas dan wali kelas">
                    <thead>
                        <tr>
                            <th>Tahun Ajaran</th>
                            <th>Semester</th>
                            <th>Kelas</th>
                            <th>Wali Kelas</th>
                            <th class="admin-table-actions">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($classAssignments as $item)
                            <tr>
                                <td>{{ $item->academicPeriod->academic_year }}</td>
                                <td>{{ $item->academicPeriod->semester }}</td>
                                <td>{{ $item->class_name }}</td>
                                <td>{{ $item->homeroomTeacher?->name ?? 'Belum ditentukan' }}</td>
                                <td class="admin-table-actions">
                                    <div class="admin-action-group">
                                        <button type="button" class="{{ $editButton }}" onclick="openClassModal({{ $item->id }})" aria-label="Edit kelas {{ $item->class_name }}" title="Edit kelas">
                                            <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                        </button>
                                        <button type="submit" form="deleteClassAssignment{{ $item->id }}" class="{{ $deleteButton }}" onclick="return confirm('Yakin ingin menghapus data kelas ini?')" aria-label="Hapus kelas {{ $item->class_name }}" title="Hapus kelas">
                                            <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-on-surface-variant">Belum ada kelas dan wali kelas.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-outline-variant bg-white shadow-sm" aria-labelledby="principal-heading">
            <div class="border-b border-outline-variant bg-surface-container-low px-5 py-4 sm:px-6">
                <h2 id="principal-heading" class="text-lg font-bold text-on-surface">Kepala Madrasah dan QR</h2>
            </div>
            <div class="grid gap-4 p-5 sm:grid-cols-2 sm:p-6">
                <label class="block">
                    <span class="text-sm font-semibold">Nama Kepala Madrasah</span>
                    <input name="kepala_sekolah" value="{{ old('kepala_sekolah', $settings['kepala_sekolah'] ?? '') }}" required maxlength="150" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">NIP</span>
                    <input name="nip_kepala_sekolah" value="{{ old('nip_kepala_sekolah', $settings['nip_kepala_sekolah'] ?? '') }}" maxlength="100" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                </label>
                <p class="text-xs leading-5 text-on-surface-variant sm:col-span-2">QR rapor mengarah ke halaman verifikasi dengan keterangan sistem yang tetap dan tidak memerlukan teks validasi manual.</p>
            </div>
        </section>

        <div class="flex justify-end">
            <button type="submit" class="{{ $primaryButton }}">
                <span class="material-symbols-outlined text-lg" aria-hidden="true">save</span>
                Simpan Pengaturan
            </button>
        </div>
    </form>

    @foreach($classAssignments as $item)
        <form id="deleteClassAssignment{{ $item->id }}" method="POST" action="{{ route('admin.settings.classes.destroy', $item) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
    @foreach($academicYearRecords as $record)
        <form id="deleteAcademicYear{{ $record['id'] }}" method="POST" action="{{ route('admin.settings.academic-years.destroy', $record['id']) }}" class="hidden">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
</div>

<div id="academicYearModal" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="academicYearModalTitle">
    <button type="button" class="fixed inset-0 cursor-default bg-black/40" data-close-academic-year-modal aria-label="Tutup modal tahun ajaran"></button>
    <div class="app-modal-panel relative mx-auto my-8 w-full max-w-md rounded-2xl bg-white p-5 shadow-xl sm:p-6">
        <div class="mb-5">
            <h2 id="academicYearModalTitle" class="text-xl font-bold text-on-surface">Tambah Tahun Ajaran</h2>
            <p class="mt-1 text-sm text-on-surface-variant">Semester Ganjil dan Genap akan dibuat otomatis.</p>
        </div>
        <form id="academicYearForm" method="POST" action="{{ route('admin.settings.academic-years.store') }}" class="space-y-5">
            @csrf
            <input id="academicYearMethod" type="hidden" name="_method" value="POST">
            <input id="academicYearId" type="hidden" name="academic_year_id">
            <input type="hidden" name="settings_action" value="academic_year">
            <label class="block">
                <span class="text-sm font-semibold">Tahun Ajaran</span>
                <input id="academicYearInput" name="academic_year" value="{{ old('settings_action') === 'academic_year' ? old('academic_year') : '' }}" required inputmode="numeric" pattern="\d{4}/\d{4}" placeholder="2025/2026" aria-describedby="academicYearHelp academicYearError" @if(old('settings_action') === 'academic_year' && $errors->has('academic_year')) aria-invalid="true" @endif class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                <span id="academicYearHelp" class="mt-2 block text-xs text-on-surface-variant">Gunakan format YYYY/YYYY dan tahun kedua harus berurutan.</span>
                @if(old('settings_action') === 'academic_year' && $errors->has('academic_year'))
                    <span id="academicYearError" class="mt-1 block text-xs font-semibold text-error">{{ $errors->first('academic_year') }}</span>
                @endif
            </label>
            <div class="app-modal-footer flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <button type="button" class="{{ $secondaryButton }}" data-close-academic-year-modal>Batal</button>
                <button type="submit" class="{{ $primaryButton }}">Simpan</button>
            </div>
        </form>
    </div>
</div>

<div id="classModal" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4 sm:p-6" role="dialog" aria-modal="true" aria-labelledby="classModalTitle">
    <button type="button" class="fixed inset-0 cursor-default bg-black/40" onclick="closeClassModal()" aria-label="Tutup modal kelas dan wali kelas"></button>
    <div class="app-modal-panel relative mx-auto my-5 w-full max-w-lg rounded-2xl bg-white p-5 shadow-xl sm:my-8 sm:p-6">
        <div class="mb-5">
            <h2 id="classModalTitle" class="text-xl font-bold text-on-surface">Tambah Kelas dan Wali Kelas</h2>
            <p class="mt-1 text-sm text-on-surface-variant">Pilih periode, kelas, dan guru yang menjadi wali kelas.</p>
        </div>
        <form id="classForm" method="POST" action="{{ route('admin.settings.classes.store') }}" class="space-y-4">
            @csrf
            <input id="classMethod" type="hidden" name="_method" value="POST">
            <input id="classAssignmentId" type="hidden" name="class_assignment_id">
            <input type="hidden" name="settings_action" value="class">
            <input id="classPeriod" type="hidden" name="academic_period_id">

            <div class="form-grid">
                <label class="block">
                    <span class="text-sm font-semibold">Tahun Ajaran</span>
                    <select id="classAcademicYear" name="academic_year" required class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary" onchange="syncClassPeriod()">
                        <option value="">Pilih Tahun Ajaran</option>
                        @foreach($academicYears as $year)
                            <option value="{{ $year }}">{{ $year }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Semester</span>
                    <select id="classSemester" name="semester" required class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary" onchange="syncClassPeriod()">
                        <option value="">Pilih Semester</option>
                        <option value="Ganjil">Ganjil</option>
                        <option value="Genap">Genap</option>
                    </select>
                </label>
            </div>

            <label class="block">
                <span class="text-sm font-semibold">Nama Kelas</span>
                <input id="className" name="class_name" required maxlength="100" placeholder="Contoh: VI A" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
            </label>

            <label class="block">
                <span class="text-sm font-semibold">Cari Wali Kelas</span>
                <input id="homeroomSearch" type="search" placeholder="Cari nama atau email guru" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary" oninput="filterHomerooms()">
            </label>

            <label class="block">
                <span class="text-sm font-semibold">Wali Kelas</span>
                <select id="homeroomTeacher" name="homeroom_teacher_id" required size="5" class="mt-1.5 w-full rounded-lg border-outline-variant px-3 py-2.5 focus:border-primary focus:ring-primary">
                    @foreach($teachers as $teacher)
                        <option value="{{ $teacher->id }}" data-search="{{ strtolower($teacher->name.' '.$teacher->email) }}">{{ $teacher->name }} — {{ $teacher->email }}</option>
                    @endforeach
                </select>
            </label>

            <div class="app-modal-footer flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                <button type="button" class="{{ $secondaryButton }}" onclick="closeClassModal()">Batal</button>
                <button type="submit" class="{{ $primaryButton }}">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const academicYearOldInput = {{ Illuminate\Support\Js::from($academicYearOldInput) }};
    const academicYearStoreUrl = @json(route('admin.settings.academic-years.store'));
    const classAssignments = {{ Illuminate\Support\Js::from($classAssignmentData) }};
    const academicPeriods = {{ Illuminate\Support\Js::from($periodLookup) }};
    const classOldInput = {{ Illuminate\Support\Js::from($classOldInput) }};
    const classStoreUrl = @json(route('admin.settings.classes.store'));

    function setModalVisibility(modalId, visible) {
        const modal = document.getElementById(modalId);

        if (!modal) {
            return;
        }

        modal.classList.toggle('hidden', !visible);
        document.body.classList.toggle('overflow-hidden', visible);
    }

    function openAcademicYearModal(data = {}) {
        const form = document.getElementById('academicYearForm');
        const isEdit = data.mode === 'edit' || Boolean(data.id);

        form.action = isEdit ? data.updateUrl : academicYearStoreUrl;
        document.getElementById('academicYearMethod').value = isEdit ? 'PUT' : 'POST';
        document.getElementById('academicYearId').value = data.id || '';
        document.getElementById('academicYearInput').value = data.name || '';
        document.getElementById('academicYearModalTitle').textContent = isEdit
            ? 'Edit Tahun Ajaran'
            : 'Tambah Tahun Ajaran';
        setModalVisibility('academicYearModal', true);
        window.setTimeout(() => document.getElementById('academicYearInput').focus(), 50);
    }

    function closeAcademicYearModal() {
        setModalVisibility('academicYearModal', false);
    }

    function initializeAcademicYearModal() {
        document.querySelectorAll('[data-open-academic-year-modal]').forEach((button) => {
            button.addEventListener('click', () => {
                openAcademicYearModal({
                    mode: button.dataset.academicYearMode,
                    id: button.dataset.academicYearId || '',
                    name: button.dataset.academicYearValue || '',
                    updateUrl: button.dataset.academicYearUpdateUrl || academicYearStoreUrl,
                });
            });
        });

        document.querySelectorAll('[data-close-academic-year-modal]').forEach((button) => {
            button.addEventListener('click', closeAcademicYearModal);
        });
    }

    function openClassModal(id = null, useOldInput = false) {
        const data = useOldInput ? classOldInput : (id ? classAssignments[id] : null);
        const form = document.getElementById('classForm');
        const isEdit = Boolean(data && data.id);
        const updateUrl = isEdit && classAssignments[data.id]
            ? classAssignments[data.id].updateUrl
            : classStoreUrl;

        form.action = updateUrl;
        document.getElementById('classMethod').value = isEdit ? 'PUT' : 'POST';
        document.getElementById('classAssignmentId').value = isEdit ? data.id : '';
        document.getElementById('classAcademicYear').value = data && data.year ? data.year : '';
        document.getElementById('classSemester').value = data && data.semester ? data.semester : '';
        document.getElementById('className').value = data && data.name ? data.name : '';
        document.getElementById('homeroomTeacher').value = data && data.teacher ? data.teacher : '';
        document.getElementById('homeroomSearch').value = '';
        document.getElementById('classModalTitle').textContent = isEdit
            ? 'Edit Kelas dan Wali Kelas'
            : 'Tambah Kelas dan Wali Kelas';

        filterHomerooms();
        syncClassPeriod();
        setModalVisibility('classModal', true);
        window.setTimeout(() => document.getElementById('classAcademicYear').focus(), 50);
    }

    function closeClassModal() {
        setModalVisibility('classModal', false);
    }

    function syncClassPeriod() {
        const year = document.getElementById('classAcademicYear').value;
        const semester = document.getElementById('classSemester');
        const yearPeriods = academicPeriods[year] || {};
        const periodId = yearPeriods[semester.value] || '';

        document.getElementById('classPeriod').value = periodId;
        semester.setCustomValidity(year && semester.value && !periodId
            ? 'Periode akademik untuk pilihan ini tidak tersedia.'
            : '');
    }

    function filterHomerooms() {
        const query = document.getElementById('homeroomSearch').value.toLowerCase();

        document.querySelectorAll('#homeroomTeacher option').forEach((option) => {
            option.hidden = !option.dataset.search.includes(query);
        });
    }

    const classForm = document.getElementById('classForm');
    if (classForm) {
        classForm.addEventListener('submit', syncClassPeriod);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeAcademicYearModal);
    } else {
        initializeAcademicYearModal();
    }
    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }

        closeAcademicYearModal();
        closeClassModal();
    });

    @if(old('settings_action') === 'academic_year' && $errors->has('academic_year'))
        openAcademicYearModal({
            mode: academicYearOldInput.id ? 'edit' : 'create',
            id: academicYearOldInput.id || '',
            name: academicYearOldInput.name || '',
            updateUrl: academicYearOldInput.updateUrl || academicYearStoreUrl,
        });
    @elseif(old('settings_action') === 'class' && $errors->any())
        openClassModal(classOldInput.id || null, true);
    @endif
</script>
@endpush
