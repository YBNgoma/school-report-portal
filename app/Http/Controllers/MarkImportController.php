<?php

namespace App\Http\Controllers;

use App\Imports\MarksSheetImport;
use App\Models\Assignment;
use App\Models\AuditLog;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Batch marks upload: preview first, nothing is written until commit.
 */
class MarkImportController extends Controller
{
    public function preview(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:4096'],
        ]);

        $import = new MarksSheetImport(SchoolClass::findOrFail($data['school_class_id']));
        Excel::import($import, $request->file('file'));

        if ($problem = $import->headingProblem()) {
            return back()->withErrors(['file' => $problem]);
        }

        $token = Str::random(32);
        Cache::put('marks-import:'.$token, [
            'user_id' => $request->user()->id,
            'term_id' => (int) $data['term_id'],
            'school_class_id' => (int) $data['school_class_id'],
            ...$import->plan(),
        ], now()->addMinutes(15));

        return redirect()->route('marks.import.show', $token);
    }

    public function show(Request $request, string $token)
    {
        $payload = $this->payload($request, $token);

        if ($payload === null) {
            return $this->expired();
        }

        return view('marks.import-preview', [
            ...$payload,
            'term' => Term::with('academicYear')->find($payload['term_id']),
            'class' => SchoolClass::find($payload['school_class_id']),
        ]);
    }

    public function commit(Request $request, string $token)
    {
        $payload = $this->payload($request, $token);

        if ($payload === null) {
            return $this->expired();
        }

        Cache::forget('marks-import:'.$token);
        $class = SchoolClass::findOrFail($payload['school_class_id']);
        $saved = 0;

        DB::transaction(function () use ($payload, $class, &$saved) {
            $assignments = $this->assignmentsFor($class, $payload['subjects']);

            foreach ($payload['rows'] as $row) {
                $student = $row['student_id']
                    ? Student::find($row['student_id'])
                    : $this->createStudent($row['name'], $class, $row['birth'] ?? null);

                if (($row['birth'] ?? null) && $student->birth_certificate_number === null) {
                    $student->update(['birth_certificate_number' => $row['birth']]);
                }

                foreach ($row['marks'] as $col => $score) {
                    Mark::updateOrCreate(
                        [
                            'student_id' => $student->id,
                            'assignment_id' => $assignments[$col],
                            'term_id' => $payload['term_id'],
                        ],
                        ['score' => $score],
                    );
                    $saved++;
                }
            }
        });

        AuditLog::record('marks.imported', sprintf(
            'Imported marks for %s: %d marks saved for %d students, %d rows rejected in the preview.',
            $class->name,
            $saved,
            count($payload['rows']),
            count($payload['problems']),
        ));

        return redirect()
            ->route('marks.index')
            ->with('status', __(':saved marks saved for :students students; :rejected rows were rejected in the preview.', [
                'saved' => $saved,
                'students' => count($payload['rows']),
                'rejected' => count($payload['problems']),
            ]));
    }

    /** @return array<int, int> column index => assignment id */
    private function assignmentsFor(SchoolClass $class, array $subjects): array
    {
        $ids = [];

        foreach ($subjects as $col => $subject) {
            $subjectModel = $subject['subject_id']
                ? Subject::findOrFail($subject['subject_id'])
                : Subject::firstOrCreate(
                    ['name' => $subject['name']],
                    ['code' => $this->uniqueCode($subject['name'])],
                );

            $ids[$col] = Assignment::firstOrCreate([
                'school_class_id' => $class->id,
                'subject_id' => $subjectModel->id,
            ])->id;
        }

        return $ids;
    }

    private function createStudent(string $name, SchoolClass $class, ?string $birth = null): Student
    {
        $next = (int) Student::max('id') + 1;

        while (Student::where('admission_number', $number = 'IMP'.str_pad((string) $next, 5, '0', STR_PAD_LEFT))->exists()) {
            $next++;
        }

        return Student::create([
            'admission_number' => $number,
            'name' => $name,
            'birth_certificate_number' => $birth,
            'school_class_id' => $class->id,
        ]);
    }

    private function uniqueCode(string $name): string
    {
        $base = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 8)) ?: 'SUBJ';
        $code = $base;

        for ($i = 2; Subject::where('code', $code)->exists(); $i++) {
            $code = $base.$i;
        }

        return $code;
    }

    private function payload(Request $request, string $token): ?array
    {
        $payload = Cache::get('marks-import:'.$token);

        return ($payload && $payload['user_id'] === $request->user()->id) ? $payload : null;
    }

    private function expired()
    {
        return redirect()->route('marks.index')->with('status', __('The import preview expired — upload the file again.'));
    }
}
