<div class="rounded-xl border border-outline-variant bg-surface-container-lowest p-4 shadow-sm sm:p-6">
    @if($errors->any())
        <div class="mb-4 p-4 bg-error-container text-on-error-container rounded-lg flex items-center gap-2">
            <span class="material-symbols-outlined">error</span>
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ $action }}" method="POST" class="space-y-5">
        @csrf
        @if($method !== 'POST')
            @method($method)
        @endif

        <div>
            <label class="block text-sm font-semibold text-on-surface-variant mb-1">Nomor Pegawai</label>
            <input type="text" name="employee_number" value="{{ old('employee_number', $teacher?->employee_number) }}" required class="w-full px-4 py-2 rounded-lg bg-surface border border-outline-variant focus:ring-2 focus:ring-primary focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-semibold text-on-surface-variant mb-1">Nama</label>
            <input type="text" name="name" value="{{ old('name', $teacher?->user?->name) }}" required class="w-full px-4 py-2 rounded-lg bg-surface border border-outline-variant focus:ring-2 focus:ring-primary focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-semibold text-on-surface-variant mb-1">Jabatan</label>
            <input type="text" name="position" value="{{ old('position', $teacher?->position) }}" required class="w-full px-4 py-2 rounded-lg bg-surface border border-outline-variant focus:ring-2 focus:ring-primary focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-semibold text-on-surface-variant mb-1">Email</label>
            <input type="email" name="email" value="{{ old('email', $teacher?->user?->email) }}" required class="w-full px-4 py-2 rounded-lg bg-surface border border-outline-variant focus:ring-2 focus:ring-primary focus:outline-none">
        </div>
        <div>
            <label class="block text-sm font-semibold text-on-surface-variant mb-1">Password</label>
            <input type="password" name="password" {{ $teacher ? '' : 'required' }} class="w-full px-4 py-2 rounded-lg bg-surface border border-outline-variant focus:ring-2 focus:ring-primary focus:outline-none">
            @if($teacher)
                <p class="text-xs text-on-surface-variant mt-1">Kosongkan jika tidak ingin mengubah password.</p>
            @endif
        </div>

        <div class="mobile-stack border-t border-outline-variant pt-4 sm:flex-row sm:justify-end">
            <a href="{{ route('admin.teachers.index') }}" class="px-4 py-2 rounded-lg text-sm font-semibold text-on-surface-variant hover:bg-surface-container transition-colors">Batal</a>
            <button type="submit" class="px-4 py-2 rounded-lg text-sm font-semibold bg-primary text-on-primary hover:bg-on-primary-fixed-variant transition-colors shadow-sm">Simpan</button>
        </div>
    </form>
</div>
