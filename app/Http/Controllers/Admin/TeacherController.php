<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassAssignment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->where('role', 'guru');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $teachers = $query->latest()->paginate(10)->withQueryString();

        return view('admin.teachers.index', compact('teachers'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'guru',
            ]);

            $user->teacher()->create();
        });

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru berhasil ditambahkan.');
    }

    public function update(Request $request, User $teacher)
    {
        abort_unless($teacher->role === 'guru', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($teacher->id)],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        DB::transaction(function () use ($teacher, $validated) {
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => 'guru',
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $teacher->update($userData);
        });

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru berhasil diperbarui.');
    }

    public function destroy(User $teacher)
    {
        abort_unless($teacher->role === 'guru', 404);

        $teacherProfile = $teacher->teacher;
        $hasAssessmentHistory = $teacherProfile && (
            $teacherProfile->tahfidzProgressRecords()->exists()
            || $teacherProfile->tilawahProgressRecords()->exists()
            || $teacherProfile->tahfidzFinalAssessmentRecords()->exists()
            || $teacherProfile->tilawahFinalAssessmentRecords()->exists()
            || $teacherProfile->tahfidzFinalAssessments()->exists()
            || $teacherProfile->tilawahFinalAssessments()->exists()
        );
        $isHomeroomTeacher = ClassAssignment::query()
            ->where('homeroom_teacher_id', $teacher->id)
            ->exists();

        if ($hasAssessmentHistory || $isHomeroomTeacher) {
            return redirect()->route('admin.teachers.index')->withErrors([
                'teacher' => 'Guru tidak dapat dihapus karena masih menjadi wali kelas atau memiliki riwayat penilaian.',
            ]);
        }

        DB::transaction(function () use ($teacher) {
            $teacher->teacher?->placements()->detach();
            $teacher->delete();
        });

        return redirect()->route('admin.teachers.index')->with('success', 'Data guru berhasil dihapus.');
    }

    public function resetPassword(Request $request, User $teacher)
    {
        abort_unless($teacher->role === 'guru', 404);

        $validated = $request->validateWithBag('resetPassword', [
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $teacher->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admin.teachers.index')->with('success', 'Password guru berhasil direset.');
    }
}
