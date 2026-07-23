@extends('layouts.guru')

@section('content')
<div class="mx-auto w-full max-w-[1200px] space-y-8 p-4 sm:p-6 lg:space-y-10 lg:p-10">
    
    @if(session('success'))
        <div class="p-4 bg-primary-container text-on-primary-container rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">check_circle</span>
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-4 bg-error-container text-on-error-container rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-primary rounded-xl p-4 mb-8 shadow-sm text-center mt-2">
        <h2 class="text-lg font-bold text-white tracking-wide">Masukan Nilai Siswa</h2>
    </div>

    <form action="{{ route('guru.scores.store') }}" method="POST" id="scoreForm">
        @csrf
        
        <section class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 shadow-sm mb-8">
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div>
                    <label class="block text-sm font-semibold text-on-surface-variant mb-2">Pilih Siswa</label>
                    <select name="student_id" required class="select2-student w-full bg-surface border border-outline-variant rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary text-sm">
                        <option value="">-- Pilih Siswa --</option>
                        @foreach($students as $s)
                            <option value="{{ $s->id }}" {{ request('student_id') == $s->id ? 'selected' : '' }}>
                                {{ $s->user->name }} ({{ $s->nis }}) - Kelas {{ $s->class }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface-variant mb-2">Tahun Ajaran</label>
                    <select name="academic_year" required class="select2-general w-full bg-surface border border-outline-variant rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary text-sm">
                        <option value="">-- Pilih Tahun --</option>
                        @foreach($taList as $ta)
                            <option value="{{ $ta }}" {{ request('ta') == $ta ? 'selected' : '' }}>{{ $ta }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-on-surface-variant mb-2">Semester</label>
                    <select name="semester" required class="select2-general w-full bg-surface border border-outline-variant rounded-lg px-4 py-2 focus:ring-2 focus:ring-primary text-sm">
                        <option value="">-- Pilih Semester --</option>
                        <option value="Ganjil" {{ request('sem') == 'Ganjil' ? 'selected' : '' }}>Ganjil</option>
                        <option value="Genap" {{ request('sem') == 'Genap' ? 'selected' : '' }}>Genap</option>
                    </select>
                </div>
            </div>
        </section>

        <section class="mb-8">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-primary">menu_book</span>
                <h3 class="text-sm font-bold text-on-surface uppercase tracking-wide">Materi Tahfidz</h3>
            </div>
            <div class="bg-white border border-outline-variant rounded-xl overflow-hidden shadow-sm mb-8">
                <div id="tahfidz-container" class="divide-y divide-outline-variant">
                    <!-- Template Tahfidz akan diinject ke sini -->
                </div>
                <div class="p-4 bg-surface-container-lowest flex justify-end">
                    <button type="button" onclick="addTahfidzRow()" class="flex items-center gap-1 text-primary font-bold hover:opacity-80 transition-all">
                        <span class="material-symbols-outlined text-xl">add_circle</span> Tambah Blok Tahfidz
                    </button>
                </div>
            </div>
        </section>

        <section class="mb-8">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-primary">auto_stories</span>
                <h3 class="text-sm font-bold text-on-surface uppercase tracking-wide">Materi Tilawah</h3>
            </div>
            <div class="bg-white border border-outline-variant rounded-xl overflow-hidden shadow-sm mb-8">
                <div id="tilawah-container" class="divide-y divide-outline-variant">
                    <!-- Template Tilawah akan diinject ke sini -->
                </div>
                <div class="p-4 bg-surface-container-lowest flex justify-end">
                    <button type="button" onclick="addTilawahBlock()" class="flex items-center gap-1 text-primary font-bold hover:opacity-80 transition-all">
                        <span class="material-symbols-outlined text-xl">add_circle</span> Tambah Blok Tilawah
                    </button>
                </div>
            </div>
        </section>

        <!-- TAJWID UMMI GHORIB -->
        <section class="mb-8" id="tajwid-section">
            <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-primary">record_voice_over</span>
                <h3 class="text-sm font-bold text-on-surface uppercase tracking-wide">Tajwid Khusus</h3>
            </div>
            
            <div class="bg-surface-container-lowest border border-outline-variant rounded-xl p-6 relative shadow-sm">
                <!-- Tombol Hapus -->
                <button type="button" onclick="document.getElementById('tajwid-section').remove()" class="absolute top-3 right-3 p-2.5 text-error opacity-70 hover:opacity-100 hover:bg-error/10 rounded transition-all" title="Hapus"><span class="material-symbols-outlined text-[22px]">delete</span></button>
                
                <!-- Judul Materi -->
                <div class="mb-4 pr-32">
                    <p class="font-bold text-on-surface text-lg">Metode UMMI Materi Ghorib</p>
                </div>
                
                <div class="grid grid-cols-1 gap-6 pr-0 sm:grid-cols-2 md:grid-cols-4 md:pr-12 mt-4">
                    <div>
                        <label class="block text-sm font-bold text-on-surface mb-2">Nilai Harian</label>
                        <input type="number" name="tajwid_khusus[nilai_harian]" class="w-full border-outline-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-on-surface mb-2">Prestasi Harian</label>
                        <select name="tajwid_khusus[prestasi_harian]" class="w-full border-outline-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary">
                            <option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-on-surface mb-2">Nilai UTS</label>
                        <input type="number" name="tajwid_khusus[nilai_uts]" class="w-full border-outline-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-on-surface mb-2">Prestasi UTS</label>
                        <select name="tajwid_khusus[prestasi_uts]" class="w-full border-outline-variant rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-primary">
                            <option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option>
                        </select>
                    </div>
                </div>
            </div>
        </section>

        <div class="flex justify-end mb-12 mt-6">
            <button type="submit" class="bg-primary text-white px-6 py-2.5 rounded-lg font-bold text-sm hover:opacity-90 transition-all flex items-center gap-2 shadow-md">
                <span class="material-symbols-outlined text-lg">save</span>
                Simpan Data
            </button>
        </div>
    </form>

    <section>
        <div class="flex items-center gap-2 mb-4">
            <span class="material-symbols-outlined text-primary">assignment_turned_in</span>
            <h3 class="text-sm font-bold text-on-surface uppercase tracking-wide">Daftar Siswa Sudah Dinilai</h3>
        </div>
        <div class="bg-surface-container-lowest border border-outline-variant rounded-xl overflow-hidden shadow-sm">
            <div class="table-responsive">
                <table class="w-full min-w-[560px] text-left">
                    <thead class="bg-surface-container-low border-b border-outline-variant">
                        <tr>
                            <th class="p-4 text-sm">No</th>
                            <th class="p-4 text-sm">Nama Siswa</th>
                            <th class="p-4 text-sm">NIS</th>
                            <th class="p-4 text-sm">Kelas</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant">
                        @forelse($scoredStudents as $idx => $scored)
                        <tr class="hover:bg-surface-container-low transition-colors">
                            <td class="p-4">{{ $idx + 1 }}</td>
                            <td class="p-4">{{ $scored->user->name }}</td>
                            <td class="p-4">{{ $scored->nis }}</td>
                            <td class="p-4">{{ $scored->class }}</td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="p-4 text-center text-on-surface-variant">Belum ada data penilaian.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>

<template id="tahfidz-template">
    <div class="relative p-6 bg-white group">
        <button type="button" onclick="this.closest('div.relative').remove()" class="absolute top-6 right-6 p-2.5 text-error opacity-70 hover:opacity-100 hover:bg-error/10 rounded transition-all" title="Hapus"><span class="material-symbols-outlined text-[22px]">delete</span></button>
        <div class="grid grid-cols-1 gap-4 pr-0 md:grid-cols-3 md:pr-12 mb-4">
            <div><label class="block text-xs font-bold text-on-surface mb-1">Bulan/Tahun</label><input type="month" name="tahfidz[__INDEX__][month_year]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary" required></div>
            <div><label class="block text-xs font-bold text-on-surface mb-1">Juz</label><input type="text" name="tahfidz[__INDEX__][juz]" placeholder="Contoh: 28" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary" required></div>
            <div><label class="block text-xs font-bold text-on-surface mb-1">Surah / Keterangan</label><input type="text" name="tahfidz[__INDEX__][surah]" placeholder="Contoh: Q.S At-Talaq - Al Munafiqun" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary"></div>
        </div>
        <div class="grid grid-cols-1 gap-4 pr-0 sm:grid-cols-2 md:grid-cols-4 md:pr-12">
            <div><label class="block text-xs font-bold text-on-surface mb-1">Nilai Harian</label><input type="number" name="tahfidz[__INDEX__][nilai_harian]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary"></div>
            <div><label class="block text-xs font-bold text-on-surface mb-1">Prestasi Harian</label><select name="tahfidz[__INDEX__][prestasi_harian]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></div>
            <div><label class="block text-xs font-bold text-on-surface mb-1">Nilai UTS</label><input type="number" name="tahfidz[__INDEX__][nilai_uts]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary"></div>
            <div><label class="block text-xs font-bold text-on-surface mb-1">Prestasi UTS</label><select name="tahfidz[__INDEX__][prestasi_uts]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></div>
        </div>
    </div>
</template>

<template id="tilawah-template">
    <div class="relative p-6 bg-white group">
        <button type="button" onclick="this.closest('div.relative').remove()" class="absolute top-3 right-3 p-2.5 text-error opacity-70 hover:opacity-100 hover:bg-error/10 rounded transition-all" title="Hapus"><span class="material-symbols-outlined text-[22px]">delete</span></button>
        <div class="grid grid-cols-1 gap-4 border-b border-outline-variant bg-surface-container-low p-4 pr-0 md:grid-cols-2 md:pr-12">
            <div><label class="block text-xs font-bold text-on-surface mb-1">Juz</label><input type="text" name="tilawah[__INDEX__][juz]" placeholder="Contoh: 3" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary" required></div>
            <div><label class="block text-xs font-bold text-on-surface mb-1">Surah / Keterangan</label><input type="text" name="tilawah[__INDEX__][surah]" placeholder="Contoh: Q.S Al Baqarah ayat 253 - Al Imran 15" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm focus:ring-2 focus:ring-primary"></div>
        </div>
        <div class="table-responsive">
            <table class="w-full table-fixed text-left mt-2 min-w-[600px]">
                <thead class="bg-surface-container-lowest">
                    <tr>
                        <th class="p-3 text-xs font-bold text-on-surface border-b w-1/5">Komponen</th>
                        <th class="p-3 text-xs font-bold text-on-surface border-b w-1/5 text-center">Nilai Harian</th>
                        <th class="p-3 text-xs font-bold text-on-surface border-b w-1/5 text-center">Prestasi Harian</th>
                        <th class="p-3 text-xs font-bold text-on-surface border-b w-1/5 text-center">Nilai UTS</th>
                        <th class="p-3 text-xs font-bold text-on-surface border-b w-1/5 text-center">Prestasi UTS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <tr>
                        <td class="p-3 font-bold text-xs text-on-surface">Kelancaran</td>
                        <td class="p-3 text-center"><input type="number" name="tilawah[__INDEX__][kelancaran_nh]" class="w-24 border-outline-variant rounded-lg px-3 py-1.5 text-sm text-center mx-auto"></td>
                        <td class="p-3"><select name="tilawah[__INDEX__][kelancaran_ph]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></td>
                        <td class="p-3 text-center"><input type="number" name="tilawah[__INDEX__][kelancaran_nuts]" class="w-24 border-outline-variant rounded-lg px-3 py-1.5 text-sm text-center mx-auto"></td>
                        <td class="p-3"><select name="tilawah[__INDEX__][kelancaran_puts]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-xs text-on-surface">Tajwid</td>
                        <td class="p-3 text-center"><input type="number" name="tilawah[__INDEX__][tajwid_nh]" class="w-24 border-outline-variant rounded-lg px-3 py-1.5 text-sm text-center mx-auto"></td>
                        <td class="p-3"><select name="tilawah[__INDEX__][tajwid_ph]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></td>
                        <td class="p-3 text-center"><input type="number" name="tilawah[__INDEX__][tajwid_nuts]" class="w-24 border-outline-variant rounded-lg px-3 py-1.5 text-sm text-center mx-auto"></td>
                        <td class="p-3"><select name="tilawah[__INDEX__][tajwid_puts]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></td>
                    </tr>
                    <tr>
                        <td class="p-3 font-bold text-xs text-on-surface">Makhroj</td>
                        <td class="p-3 text-center"><input type="number" name="tilawah[__INDEX__][makhroj_nh]" class="w-24 border-outline-variant rounded-lg px-3 py-1.5 text-sm text-center mx-auto"></td>
                        <td class="p-3"><select name="tilawah[__INDEX__][makhroj_ph]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></td>
                        <td class="p-3 text-center"><input type="number" name="tilawah[__INDEX__][makhroj_nuts]" class="w-24 border-outline-variant rounded-lg px-3 py-1.5 text-sm text-center mx-auto"></td>
                        <td class="p-3"><select name="tilawah[__INDEX__][makhroj_puts]" class="w-full border-outline-variant rounded-lg px-3 py-1.5 text-sm"><option value="">Pilih</option><option value="ممتاز">ممتاز</option><option value="جيد جدا">جيد جدا</option><option value="جيد">جيد</option><option value="مقبول">مقبول</option><option value="راسب">راسب</option></select></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
@endsection

@stack('scripts')
<script>
    let tahfidzIndex = 0;
    let tilawahIndex = 0;

    function addTahfidzRow() {
        const template = document.getElementById('tahfidz-template').innerHTML;
        const html = template.replace(/__INDEX__/g, tahfidzIndex++);
        document.getElementById('tahfidz-container').insertAdjacentHTML('beforeend', html);
    }

    function addTilawahBlock() {
        const template = document.getElementById('tilawah-template').innerHTML;
        const html = template.replace(/__INDEX__/g, tilawahIndex++);
        document.getElementById('tilawah-container').insertAdjacentHTML('beforeend', html);
    }

    // Inisiasi baris pertama secara otomatis saat halaman dimuat
    document.addEventListener('DOMContentLoaded', () => {
        addTahfidzRow();
        addTilawahBlock();
    });
</script>

<!-- SELECT2 LIBRARY & CUSTOM STYLING -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<style>
    /* Styling Dropdown Select2 agar rapi seperti Tailwind */
    .select2-container .select2-selection--single {
        height: 42px; border-color: #e5e7eb; border-radius: 0.5rem;
        padding: 0.375rem 0.75rem; display: flex; align-items: center; font-size: 0.875rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow { height: 40px; right: 10px; }
    .select2-container--default .select2-selection--single .select2-selection__rendered { color: #121c2a; line-height: 1.5; padding-left: 0; }
    
    /* Paksa hover/active berwarna primary (Hijau) */
    .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
        background-color: #006c49 !important; 
        color: white !important;
    }
    
    /* Batasi maksimal tampil 7 item (Asumsi 1 item ~32px, 7 x 32 = 224px) */
    .select2-results__options {
        max-height: 224px !important;
        overflow-y: auto !important;
    }
</style>

<script>
    $(document).ready(function() {
        $('.select2-student').select2({
            width: '100%',
            placeholder: "-- Pilih Siswa --",
            allowClear: true
        });

        $('.select2-general').select2({
            width: '100%',
            minimumResultsForSearch: -1 // Menyembunyikan form search karena opsinya sedikit
        });
    });
</script>
