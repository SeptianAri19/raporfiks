@extends('layouts.app')

@section('content')
<div class="mx-auto w-full max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
    @if(session('success'))
        <div class="mb-4 rounded-lg bg-primary-container p-4 text-on-primary-container" role="status">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="mb-4 rounded-lg bg-error-container p-4 text-on-error-container" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="toolbar-responsive mb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-bold text-on-surface sm:text-4xl">Penempatan Siswa</h1>
            <p class="mt-1 text-sm text-on-surface-variant sm:text-base">Riwayat kelas, wali kelas, dan guru pengampu.</p>
        </div>
        <button type="button" onclick="openModal()" class="admin-btn admin-btn-primary self-start sm:self-auto">
            <span class="material-symbols-outlined text-lg" aria-hidden="true">add</span>
            Tambah Penempatan
        </button>
    </div>

    <form method="GET" class="form-grid mb-5 lg:grid-cols-6">
        <input name="search" value="{{ request('search') }}" placeholder="Nama/NIS" class="rounded-lg border border-outline-variant px-3 py-2 text-sm">
        <select name="academic_year" class="rounded-lg border border-outline-variant px-3 py-2 text-sm">
            <option value="">Semua tahun</option>
            @foreach($periods->pluck('academic_year')->unique() as $year)
                <option value="{{ $year }}" @selected(request('academic_year') === $year)>{{ $year }}</option>
            @endforeach
        </select>
        <select name="semester" class="rounded-lg border border-outline-variant px-3 py-2 text-sm">
            <option value="">Semua semester</option>
            <option value="Ganjil" @selected(request('semester') === 'Ganjil')>Ganjil</option>
            <option value="Genap" @selected(request('semester') === 'Genap')>Genap</option>
        </select>
        <select name="class_assignment_id" class="rounded-lg border border-outline-variant px-3 py-2 text-sm">
            <option value="">Semua kelas</option>
            @foreach($classes as $class)
                <option value="{{ $class->id }}" @selected((string) request('class_assignment_id') === (string) $class->id)>{{ $class->class_name }}</option>
            @endforeach
        </select>
        <select name="homeroom_teacher_id" class="rounded-lg border border-outline-variant px-3 py-2 text-sm">
            <option value="">Semua wali</option>
            @foreach($teachers as $teacher)
                <option value="{{ $teacher->user_id }}" @selected((string) request('homeroom_teacher_id') === (string) $teacher->user_id)>{{ $teacher->user->name }}</option>
            @endforeach
        </select>
        <button class="admin-btn admin-btn-primary">Filter</button>
    </form>

    <section class="overflow-hidden rounded-xl border border-outline-variant bg-white" aria-label="Daftar penempatan siswa">
        <div class="admin-table-wrap table-responsive">
            <table class="admin-table min-w-[1150px] text-left">
                <thead>
                    <tr>
                        <th class="admin-table-number">No</th>
                        <th>Nama Siswa</th>
                        <th>NIS</th>
                        <th>Tahun Ajaran</th>
                        <th>Semester</th>
                        <th>Kelas</th>
                        <th>Wali Kelas</th>
                        <th>Guru Pengampu</th>
                        <th class="admin-table-actions">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($placements as $placement)
                        <tr>
                            <td class="admin-table-number">{{ ($placements->firstItem() ?? 0) + $loop->index }}</td>
                            <td>{{ $placement->student->user->name }}</td>
                            <td>{{ $placement->student->nis }}</td>
                            <td>{{ $placement->classAssignment->academicPeriod->academic_year }}</td>
                            <td>{{ $placement->classAssignment->academicPeriod->semester }}</td>
                            <td>{{ $placement->classAssignment->class_name }}</td>
                            <td>{{ $placement->classAssignment->homeroomTeacher?->name ?? 'Belum ditentukan' }}</td>
                            <td>
                                <div class="flex min-w-44 flex-wrap gap-1">
                                    @foreach($placement->teachers as $teacher)
                                        <span class="inline-block rounded-full bg-primary/10 px-2 py-1 text-xs text-primary">{{ $teacher->user->name }}</span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="admin-table-actions">
                                <div class="admin-action-group">
                                    <button type="button" onclick="openModal({{ $placement->id }})" class="admin-icon-action admin-icon-action-edit" aria-label="Edit penempatan {{ $placement->student->user->name }}" title="Edit penempatan">
                                        <span class="material-symbols-outlined" aria-hidden="true">edit</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.student-placements.destroy', $placement) }}" onsubmit="return confirm('Yakin ingin menghapus penempatan siswa ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="admin-icon-action admin-icon-action-delete" aria-label="Hapus penempatan {{ $placement->student->user->name }}" title="Hapus penempatan">
                                            <span class="material-symbols-outlined" aria-hidden="true">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-10 text-center text-on-surface-variant">Belum ada penempatan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-outline-variant p-4">{{ $placements->links() }}</div>
    </section>
</div>

<div id="modal" class="app-modal fixed inset-0 z-[100] hidden overflow-y-auto p-4" role="dialog" aria-modal="true" aria-labelledby="title">
    <button type="button" class="fixed inset-0 cursor-default bg-black/30" onclick="closeModal()" aria-label="Tutup modal"></button>
    <div class="app-modal-panel relative mx-auto my-3 w-full max-w-2xl rounded-xl bg-white p-5 shadow-xl sm:my-6 sm:p-6">
        <h3 id="title" class="mb-4 text-xl font-bold">Tambah Penempatan</h3>
        <form id="form" method="POST" action="{{ route('admin.student-placements.store') }}" class="space-y-4">
            @csrf
            <input id="method" type="hidden" name="_method" value="POST">

            <div>
                <label class="text-sm font-semibold">Pilih Siswa</label>
                <div id="selectedStudents" class="my-2 flex flex-wrap gap-1"></div>
                <input id="studentSearch" placeholder="Cari nama atau NIS" class="w-full rounded-lg border border-outline-variant p-2 text-sm" onfocus="searchStudents()" oninput="searchStudents()">
                <div id="studentResults" class="max-h-40 overflow-auto rounded-b-lg border border-t-0 border-outline-variant"></div>
            </div>

            <div class="form-grid">
                <div>
                    <label class="text-sm font-semibold">Tahun Ajaran</label>
                    <select id="year" name="academic_year" required class="mt-1 w-full rounded-lg border border-outline-variant p-2 text-sm" onchange="loadClasses()">
                        <option value="">Pilih Tahun</option>
                        @foreach($periods->pluck('academic_year')->unique() as $yearOption)
                            <option value="{{ $yearOption }}" @selected($activePeriod?->academic_year === $yearOption)>{{ $yearOption }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-semibold">Semester</label>
                    <select id="semester" name="semester" required class="mt-1 w-full rounded-lg border border-outline-variant p-2 text-sm" onchange="loadClasses()">
                        <option value="">Pilih Semester</option>
                        <option value="Ganjil" @selected($activePeriod?->semester === 'Ganjil')>Ganjil</option>
                        <option value="Genap" @selected($activePeriod?->semester === 'Genap')>Genap</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="text-sm font-semibold">Kelas</label>
                <select id="classAssignment" name="class_assignment_id" required class="mt-1 w-full rounded-lg border border-outline-variant p-2 text-sm" onchange="showHomeroom()"><option value="">Pilih Kelas</option></select>
                <p id="classMessage" class="mt-1 text-sm text-error"></p>
            </div>
            <div>
                <label class="text-sm font-semibold">Wali Kelas</label>
                <input id="homeroom" readonly value="Pilih kelas terlebih dahulu" class="mt-1 w-full rounded-lg border border-outline-variant bg-gray-100 p-2 text-sm">
            </div>
            <div>
                <label class="text-sm font-semibold">Guru Pengampu</label>
                <div id="selectedTeachers" class="my-2 flex flex-wrap gap-1"></div>
                <input id="teacherSearch" placeholder="Cari nama atau email" class="w-full rounded-lg border border-outline-variant p-2 text-sm" onfocus="searchTeachers()" oninput="searchTeachers()">
                <div id="teacherResults" class="max-h-40 overflow-auto rounded-b-lg border border-t-0 border-outline-variant"></div>
            </div>
            <div class="app-modal-footer flex flex-col-reverse gap-2 pt-1 sm:flex-row sm:justify-end">
                <button type="button" onclick="closeModal()" class="admin-btn admin-btn-secondary">Batal</button>
                <button type="submit" class="admin-btn admin-btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
const placementData = @json($placementData);
const teacherData = @json($teachers->mapWithKeys(fn($teacher) => [$teacher->id => $teacher->user->name.' - '.$teacher->user->email]));
const classData = @json($classes->mapWithKeys(fn($class) => [$class->id => ['year' => $class->academicPeriod->academic_year, 'semester' => $class->academicPeriod->semester]]));
const urls = {
    students: @json(route('admin.student-placements.search-students')),
    teachers: @json(route('admin.student-placements.search-teachers')),
    classes: @json(route('admin.student-placements.classes')),
};
let students = new Map();
let teachers = new Map();
let classOptions = [];

function openModal(id = null) {
    students.clear();
    teachers.clear();
    const data = id ? placementData[id] : null;
    document.getElementById('form').action = id ? @json(url('/admin/student-placements')) + '/' + id : @json(route('admin.student-placements.store'));
    document.getElementById('method').value = id ? 'PUT' : 'POST';
    document.getElementById('title').textContent = id ? 'Edit Penempatan' : 'Tambah Penempatan';
    if (data) {
        students.set(String(data.student_id), data.student_text);
        data.teacher_ids.forEach((teacherId) => teachers.set(String(teacherId), teacherData[teacherId]));
        document.getElementById('year').value = classData[data.class_assignment_id].year;
        document.getElementById('semester').value = classData[data.class_assignment_id].semester;
        loadClasses(data.class_assignment_id);
    } else {
        loadClasses();
    }
    render();
    document.getElementById('modal').classList.remove('hidden');
    searchStudents();
    searchTeachers();
}

function closeModal() { document.getElementById('modal').classList.add('hidden'); }
async function get(url, query = '') { return (await fetch(url + '?q=' + encodeURIComponent(query), {headers: {Accept: 'application/json'}})).json(); }
async function searchStudents() {
    const rows = (await get(urls.students, document.getElementById('studentSearch').value)).filter((item) => !students.has(String(item.id)));
    renderSearchResults('studentResults', rows, addStudent);
}
async function searchTeachers() {
    const rows = (await get(urls.teachers, document.getElementById('teacherSearch').value)).filter((item) => !teachers.has(String(item.id)));
    renderSearchResults('teacherResults', rows, addTeacher);
}
function renderSearchResults(containerId, rows, onSelect) {
    const buttons = rows.map((item) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'block w-full p-2 text-left text-sm hover:bg-surface-container-low';
        button.textContent = item.text;
        button.addEventListener('click', () => onSelect(item));
        return button;
    });
    document.getElementById(containerId).replaceChildren(...buttons);
}
function addStudent(item) { students.set(String(item.id), item.text); render(); searchStudents(); }
function addTeacher(item) { teachers.set(String(item.id), item.text); render(); searchTeachers(); }
function removeStudent(id) { students.delete(id); render(); }
function removeTeacher(id) { teachers.delete(id); render(); }
function render() {
    const edit = document.getElementById('method').value === 'PUT';
    renderSelections('selectedStudents', students, edit ? 'student_id' : 'student_ids[]', removeStudent, 'siswa');
    renderSelections('selectedTeachers', teachers, 'teacher_ids[]', removeTeacher, 'guru');
}
function renderSelections(containerId, entries, inputName, onRemove, itemLabel) {
    const nodes = [...entries].map(([id, label]) => {
        const wrapper = document.createElement('span');
        wrapper.className = 'rounded bg-primary/10 px-2 py-1 text-sm';
        wrapper.append(document.createTextNode(label + ' '));

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.setAttribute('aria-label', `Hapus ${itemLabel} terpilih`);
        removeButton.textContent = '×';
        removeButton.addEventListener('click', () => onRemove(id));

        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = inputName;
        input.value = id;
        wrapper.append(removeButton, input);
        return wrapper;
    });
    document.getElementById(containerId).replaceChildren(...nodes);
}
async function loadClasses(selected = null) {
    const year = document.getElementById('year').value;
    const semester = document.getElementById('semester').value;
    if (!year || !semester) {
        document.getElementById('classMessage').textContent = 'Pilih Tahun Ajaran dan Semester.';
        return;
    }
    classOptions = await (await fetch(urls.classes + '?academic_year=' + encodeURIComponent(year) + '&semester=' + encodeURIComponent(semester))).json();
    const select = document.getElementById('classAssignment');
    select.replaceChildren(
        new Option('Pilih Kelas', ''),
        ...classOptions.map((item) => new Option(item.text, item.id)),
    );
    document.getElementById('classMessage').textContent = classOptions.length ? '' : 'Belum ada kelas untuk periode ini.';
    if (selected) select.value = selected;
    showHomeroom();
}
function showHomeroom() {
    const selectedClass = classOptions.find((item) => String(item.id) === document.getElementById('classAssignment').value);
    document.getElementById('homeroom').value = selectedClass?.homeroom || 'Pilih kelas terlebih dahulu';
}
</script>
@endpush
