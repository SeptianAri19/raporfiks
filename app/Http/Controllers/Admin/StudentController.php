<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use App\Services\StudentCredentialService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class StudentController extends Controller
{
    public function __construct(private readonly StudentCredentialService $credentials) {}

    public function index(Request $request)
    {
        $students = $this->filteredStudents($request->string('search')->toString())
            ->latest('students.id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.students.index', compact('students'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->studentRules());

        DB::transaction(fn () => $this->createStudent($validated));

        return redirect()->route('admin.students.index')->with('success', 'Data siswa dan akun login berhasil ditambahkan.');
    }

    public function update(Request $request, Student $student)
    {
        $validated = $request->validate($this->studentRules($student));
        $nisChanged = $student->nis !== $validated['nis'];

        DB::transaction(function () use ($student, $validated, $nisChanged) {
            $student->update([
                'nis' => $validated['nis'],
                'phone_number' => $validated['phone_number'],
            ]);

            $userData = ['name' => $validated['name']];

            if ($nisChanged) {
                $userData['email'] = $this->credentials->loginEmail($validated['nis']);
                $userData['password'] = Hash::make($this->credentials->initialPassword($validated['nis']));
            }

            $student->user->update($userData);
        });

        return redirect()->route('admin.students.index')->with('success', 'Data siswa berhasil diperbarui.');
    }

    public function destroy(Student $student)
    {
        DB::transaction(function () use ($student) {
            $user = $student->user;
            $student->delete();
            $user?->delete();
        });

        return redirect()->route('admin.students.index')->with('success', 'Data siswa berhasil dihapus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:10240'],
        ]);

        try {
            $rows = IOFactory::load($request->file('file')->getRealPath())
                ->getActiveSheet()
                ->toArray(null, true, true, false);
        } catch (Throwable) {
            return back()->withErrors(['file' => 'File Excel tidak dapat dibaca.']);
        }

        $headers = array_map(fn ($value) => mb_strtolower(trim((string) $value)), array_shift($rows) ?? []);
        $expected = ['nama siswa', 'nis', 'no hp'];

        if (array_slice($headers, 0, 3) !== $expected) {
            return back()->withErrors(['file' => 'Header harus: Nama Siswa, NIS, No HP.']);
        }

        $success = 0;
        $failures = [];

        foreach ($rows as $index => $row) {
            $data = [
                'name' => trim((string) ($row[0] ?? '')),
                'nis' => trim((string) ($row[1] ?? '')),
                'phone_number' => trim((string) ($row[2] ?? '')),
            ];

            if ($data['name'] === '' && $data['nis'] === '' && $data['phone_number'] === '') {
                continue;
            }

            $validator = validator($data, $this->studentRules());

            if ($validator->fails()) {
                $failures[] = 'Baris '.($index + 2).': '.$validator->errors()->first();

                continue;
            }

            try {
                DB::transaction(fn () => $this->createStudent($data));
                $success++;
            } catch (Throwable) {
                $failures[] = 'Baris '.($index + 2).': gagal menyimpan data.';
            }
        }

        return redirect()->route('admin.students.index')->with([
            'success' => "Import selesai: {$success} berhasil, ".count($failures).' gagal.',
            'import_failures' => $failures,
        ]);
    }

    public function template()
    {
        return $this->downloadSpreadsheet(
            ['Nama Siswa', 'NIS', 'No HP'],
            [['Contoh Siswa', '240015', '081234567890']],
            'template-import-siswa.xlsx'
        );
    }

    public function exportAccounts(Request $request)
    {
        $rows = $this->filteredStudents($request->string('search')->toString())
            ->orderBy('students.nis')
            ->get()
            ->map(fn (Student $student) => [
                $student->user->name,
                $student->nis,
                $this->credentials->loginEmail($student->nis),
                $this->credentials->initialPassword($student->nis),
            ])->all();

        return $this->downloadSpreadsheet(
            ['Nama Siswa', 'NIS', 'Email Login', 'Password Awal'],
            $rows,
            'data-akun-siswa.xlsx'
        );
    }

    private function studentRules(?Student $student = null): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'phone_number' => ['required', 'string', 'max:16', 'regex:/^\+?[0-9]{8,15}$/'],
            'nis' => [
                'required', 'string', 'max:50',
                Rule::unique('students', 'nis')->ignore($student?->id),
                function (string $attribute, mixed $value, \Closure $fail) use ($student) {
                    $exists = User::where('email', $this->credentials->loginEmail((string) $value))
                        ->when($student, fn ($query) => $query->whereKeyNot($student->user_id))
                        ->exists();

                    if ($exists) {
                        $fail('Email login dari NIS tersebut sudah digunakan.');
                    }
                },
            ],
        ];
    }

    private function createStudent(array $data): Student
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $this->credentials->loginEmail($data['nis']),
            'password' => Hash::make($this->credentials->initialPassword($data['nis'])),
            'role' => 'student',
        ]);

        return Student::create([
            'user_id' => $user->id,
            'nis' => $data['nis'],
            'phone_number' => $data['phone_number'],
            'class' => '',
        ]);
    }

    private function filteredStudents(string $search): Builder
    {
        return Student::query()->with('user')->when($search !== '', function (Builder $query) use ($search) {
            $query->where(function (Builder $query) use ($search) {
                $query->where('nis', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $query) => $query
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));
            });
        });
    }

    private function downloadSpreadsheet(array $headers, array $rows, string $filename)
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($headers, null, 'A1');
        if ($rows !== []) {
            $sheet->fromArray($rows, null, 'A2');
        }
        $sheet->getStyle('A1:'.$sheet->getHighestColumn().'1')->getFont()->setBold(true);
        foreach (range('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $path = tempnam(sys_get_temp_dir(), 'eraport_excel_');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return response()->download($path, $filename)->deleteFileAfterSend(true);
    }
}
