<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicPeriod;
use App\Models\ClassAssignment;
use App\Models\Student;
use App\Models\StudentPlacement;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentPlacementController extends Controller
{
    public function index(Request $r)
    {
        $q = StudentPlacement::with(['student.user', 'classAssignment.academicPeriod', 'classAssignment.homeroomTeacher', 'teachers.user'])->whereNotNull('class_assignment_id');
        $q->when($r->search, fn ($x, $v) => $x->whereHas('student', fn ($s) => $s->where('nis', 'like', "%$v%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%$v%"))))->when($r->academic_year, fn ($x, $v) => $x->whereHas('classAssignment.academicPeriod', fn ($p) => $p->where('academic_year', $v)))->when($r->semester, fn ($x, $v) => $x->whereHas('classAssignment.academicPeriod', fn ($p) => $p->where('semester', $v)))->when($r->class_assignment_id, fn ($x, $v) => $x->where('class_assignment_id', $v))->when($r->homeroom_teacher_id, fn ($x, $v) => $x->whereHas('classAssignment', fn ($c) => $c->where('homeroom_teacher_id', $v)));
        $placements = $q->latest()->paginate(10)->withQueryString();
        $periods = AcademicPeriod::orderByDesc('academic_year')->orderBy('semester')->get();
        $classes = ClassAssignment::with(['academicPeriod', 'homeroomTeacher'])->get();
        $teachers = Teacher::with('user')->whereHas('user', fn ($x) => $x->where('role', 'guru'))->get();
        $activePeriod = AcademicPeriod::where('is_active', true)->first();
        $placementData = $placements->getCollection()->mapWithKeys(fn ($p) => [$p->id => ['id' => $p->id, 'student_id' => $p->student_id, 'student_text' => $p->student->user->name.' - '.$p->student->nis, 'class_assignment_id' => $p->class_assignment_id, 'teacher_ids' => $p->teachers->pluck('id')]]);

        return view('admin.student-placements.index', compact('placements', 'periods', 'classes', 'teachers', 'activePeriod', 'placementData'));
    }

    public function searchStudents(Request $r)
    {
        $q = $r->string('q');

        return Student::with('user:id,name')->when($q->isNotEmpty(), fn ($x) => $x->where(fn ($y) => $y->where('nis', 'like', '%'.$q.'%')->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$q.'%'))))->limit($q->isEmpty() ? 5 : 20)->get()->map(fn ($s) => ['id' => $s->id, 'text' => $s->user->name.' - '.$s->nis]);
    }

    public function searchTeachers(Request $r)
    {
        $q = $r->string('q');

        return Teacher::with('user:id,name,email')->whereHas('user', fn ($u) => $u->where('role', 'guru')->when($q->isNotEmpty(), fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', '%'.$q.'%')->orWhere('email', 'like', '%'.$q.'%'))))->limit($q->isEmpty() ? 5 : 20)->get()->map(fn ($t) => ['id' => $t->id, 'text' => $t->user->name.' - '.$t->user->email]);
    }

    public function classes(Request $r)
    {
        $validated = $r->validate([
            'academic_year' => ['required', 'string', 'max:20', Rule::exists('academic_periods', 'academic_year')],
            'semester' => ['required', Rule::in(['Ganjil', 'Genap'])],
        ]);

        return ClassAssignment::with('homeroomTeacher:id,name,email')
            ->whereHas('academicPeriod', fn ($query) => $query
                ->where('academic_year', $validated['academic_year'])
                ->where('semester', $validated['semester']))
            ->get()
            ->map(fn ($class) => [
                'id' => $class->id,
                'text' => $class->class_name,
                'homeroom' => $class->homeroomTeacher?->name ?? 'Wali kelas belum ditentukan',
            ]);
    }

    public function store(Request $r)
    {
        $v = $this->validated($r, true);
        $class = $this->matchingClass($v);
        $created = 0;
        $skipped = 0;
        DB::transaction(function () use ($v, $class, &$created, &$skipped) {
            foreach (array_unique($v['student_ids']) as $id) {
                if (StudentPlacement::where('student_id', $id)->where('class_assignment_id', $class->id)->exists()) {
                    $skipped++;

                    continue;
                }

                $p = StudentPlacement::create($this->placementData($id, $class));
                $p->teachers()->sync(array_unique($v['teacher_ids']));
                $created++;
            }
        });

        return redirect()->route('admin.student-placements.index')->with('success', "Penempatan selesai: $created berhasil, $skipped dilewati.");
    }

    public function update(Request $r, StudentPlacement $studentPlacement)
    {
        $v = $this->validated($r, false);
        $class = $this->matchingClass($v);
        $r->validate(['student_id' => [Rule::unique('student_placements')->where(fn ($q) => $q->where('class_assignment_id', $class->id))->ignore($studentPlacement->id)]]);
        DB::transaction(function () use ($v, $class, $studentPlacement) {
            $studentPlacement->update($this->placementData($v['student_id'], $class));
            $studentPlacement->teachers()->sync(array_unique($v['teacher_ids']));
        });

        return redirect()->route('admin.student-placements.index')->with('success', 'Penempatan diperbarui.');
    }

    public function destroy(StudentPlacement $studentPlacement)
    {
        DB::transaction(function () use ($studentPlacement) {
            $studentPlacement->teachers()->detach();
            $studentPlacement->delete();
        });

        return redirect()->route('admin.student-placements.index')->with('success', 'Penempatan dihapus.');
    }

    private function validated(Request $r, bool $batch): array
    {
        $rules = ['academic_year' => ['required', 'string'], 'semester' => ['required', Rule::in(['Ganjil', 'Genap'])], 'class_assignment_id' => ['required', 'exists:class_assignments,id'], 'teacher_ids' => ['required', 'array', 'min:1'], 'teacher_ids.*' => ['distinct', Rule::exists('teachers', 'id')->where(fn ($q) => $q->whereIn('user_id', DB::table('users')->where('role', 'guru')->select('id')))]];
        $rules += $batch ? ['student_ids' => ['required', 'array', 'min:1'], 'student_ids.*' => ['distinct', 'exists:students,id']] : ['student_id' => ['required', 'exists:students,id']];

        return $r->validate($rules);
    }

    private function matchingClass(array $v): ClassAssignment
    {
        return ClassAssignment::with('academicPeriod')->whereKey($v['class_assignment_id'])->whereHas('academicPeriod', fn ($q) => $q->where('academic_year', $v['academic_year'])->where('semester', $v['semester']))->firstOr(fn () => throw ValidationException::withMessages(['class_assignment_id' => 'Kelas tidak sesuai dengan periode yang dipilih.']));
    }

    private function placementData(int $studentId, ClassAssignment $c): array
    {
        return ['student_id' => $studentId, 'class_assignment_id' => $c->id, 'academic_period_id' => $c->academic_period_id, 'class' => $c->class_name, 'academic_year' => $c->academicPeriod->academic_year, 'semester' => $c->academicPeriod->semester];
    }
}
