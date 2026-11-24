<?php

namespace App\Http\Controllers;

use App\Exports\SheetExport;
use App\Imports\GuardianSheetImport;
use App\Imports\RowSheetImport;
use App\Imports\StudentSheetImport;
use App\Imports\TeacherSheetImport;
use App\Models\AuditLog;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Excel as Writer;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Spreadsheet import with a preview step (valid rows are listed, problem
 * rows are shown with their row numbers and messages, and nothing is
 * written until "Commit import") and CSV/.xlsx exports for students,
 * guardians and teachers.
 */
class PeopleTransferController extends Controller
{
    private const KINDS = [
        'students' => [
            'import' => StudentSheetImport::class,
            'list' => 'students.index',
        ],
        'guardians' => [
            'import' => GuardianSheetImport::class,
            'list' => 'guardians.index',
        ],
        'teachers' => [
            'import' => TeacherSheetImport::class,
            'list' => 'users.index',
        ],
    ];

    public function preview(Request $request, string $kind)
    {
        $importClass = $this->kind($kind)['import'];

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:4096'],
        ]);

        /** @var RowSheetImport $import */
        $import = new $importClass;
        // The read runs the ToArray callback that fills the row collection.
        Excel::import($import, $request->file('file'));

        if ($problem = $import->headingProblem()) {
            return back()->withErrors(['file' => $problem]);
        }

        $token = Str::random(32);
        Cache::put('sheet-import:'.$token, [
            'kind' => $kind,
            'list' => $this->kind($kind)['list'],
            'headers' => $importClass::HEADERS,
            'rows' => $import->rows(),
            'problems' => $import->problems(),
        ], now()->addMinutes(15));

        return redirect()->route('people.import.show', $token);
    }

    public function show(string $token)
    {
        $payload = Cache::get('sheet-import:'.$token);

        if ($payload === null) {
            return redirect()->route('dashboard')->with(
                'status',
                __('The import preview expired — start the import again.'),
            );
        }

        return view('imports.preview', $payload);
    }

    public function commit(string $token)
    {
        $payload = Cache::pull('sheet-import:'.$token);

        if ($payload === null) {
            return redirect()->route('dashboard')->with(
                'status',
                __('The import preview expired — start the import again.'),
            );
        }

        /** @var RowSheetImport $import */
        $import = new ($this->kind($payload['kind'])['import']);
        $saved = 0;

        DB::transaction(function () use ($import, $payload, &$saved) {
            foreach ($payload['rows'] as $row) {
                $import->persist($row);
                $saved++;
            }
        });

        AuditLog::record('people.imported', sprintf(
            'Committed %s import: %d rows saved, %d rows rejected in the preview.',
            $payload['kind'],
            $saved,
            count($payload['problems']),
        ));

        return redirect()
            ->route($this->kind($payload['kind'])['list'])
            ->with('status', __(
                'Imported :saved rows; :rejected rows were rejected in the preview.',
                ['saved' => $saved, 'rejected' => count($payload['problems'])],
            ));
    }

    public function export(string $kind, string $format = 'csv')
    {
        [$headers, $rows] = $this->sheet($kind);

        return Excel::download(
            new SheetExport($headers, $rows),
            $kind.'.'.($format === 'xlsx' ? 'xlsx' : 'csv'),
            $format === 'xlsx' ? Writer::XLSX : Writer::CSV,
        );
    }

    private function kind(string $kind): array
    {
        return self::KINDS[$kind] ?? abort(404, 'Unknown import type.');
    }

    /** @return array{0: list<string>, 1: list<array<string, mixed>>} */
    private function sheet(string $kind): array
    {
        $rows = match ($kind) {
            'students' => Student::orderBy('name')->get()->map(fn (Student $s) => [
                'admission_number' => $s->admission_number,
                'name' => $s->name,
                'date_of_birth' => $s->date_of_birth?->format('Y-m-d'),
                'birth_certificate_number' => $s->birth_certificate_number,
            ])->all(),
            'guardians' => Guardian::with('students')->orderBy('name')->get()->map(fn (Guardian $g) => [
                'name' => $g->name,
                'phone' => $g->phone,
                'email' => $g->email,
                'admission_numbers' => $g->students->pluck('admission_number')->implode(', '),
            ])->all(),
            'teachers' => User::role(Roles::TEACHER)->with('subjects')->orderBy('name')->get()->map(fn (User $u) => [
                'name' => $u->name,
                'email' => $u->email,
                'subjects' => $u->subjects->pluck('name')->implode(', '),
            ])->all(),
            default => abort(404, 'Unknown import type.'),
        };

        $headers = match ($kind) {
            'students' => StudentSheetImport::HEADERS,
            'guardians' => ['name', 'phone', 'email', 'admission_numbers'],
            'teachers' => TeacherSheetImport::HEADERS,
        };

        return [$headers, $rows];
    }
}
