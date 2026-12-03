<?php

namespace App\Imports;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToArray;

/**
 * Wide marks sheet: [BIRTH ENTRY NO,] SURNAME, NAME, then one column per subject.
 * The birth-entry number is what parents sign in with, so it identifies the
 * student first; without it students are matched by name inside the class.
 * Students are matched inside the chosen class regardless of name order;
 * unknown students and subjects are flagged so they get created on commit.
 */
class MarksSheetImport implements SkipsEmptyRows, ToArray
{
    /** @var array<int, array{name: string, subject_id: int|null}> column index => subject */
    private array $subjects = [];

    /** @var array<string, array{student_id: int|null, name: string, birth: string|null, marks: array<int, float>}> */
    private array $rows = [];

    /** @var array<string, array<int, string>> */
    private array $problems = [];

    public function __construct(private readonly SchoolClass $class) {}

    private bool $handled = false;

    public function array(array $rows): void
    {
        // Called once per sheet; only the first sheet with data is used.
        if ($this->handled || $rows === []) {
            return;
        }
        $this->handled = true;

        $first = reset($rows);
        if (is_array($first) && is_array(reset($first))) {
            $rows = $first;
        }

        $rows = array_values($rows);
        $headings = array_map(fn ($h) => trim((string) $h), (array) ($rows[0] ?? []));
        $lower = array_map('mb_strtolower', $headings);

        $birthCol = $this->findBirthColumn($lower);
        $surnameCol = array_search('surname', $lower, true);
        $nameCol = array_search('name', $lower, true);

        if ($surnameCol === false || $nameCol === false) {
            $this->problems['heading'] = [__('The first row must contain the columns: surname, name, followed by one column per subject.')];

            return;
        }

        $this->readSubjects($headings, array_filter([$surnameCol, $nameCol, $birthCol], fn ($c) => $c !== null));

        if ($this->subjects === []) {
            $this->problems['heading'] = [__('No subject columns were found after the surname and name columns.')];

            return;
        }

        $seen = [];
        $existing = $this->class->students()->get()->mapWithKeys(
            fn ($s) => [$this->nameKey($s->name) => $s],
        );
        $byBirth = Student::whereNotNull('birth_certificate_number')->get()->keyBy('birth_certificate_number');
        $seenBirth = [];

        foreach (array_slice($rows, 1, null, true) as $offset => $row) {
            $row = (array) $row;
            $line = (string) ($offset + 1);
            $name = $this->fullName($row[$surnameCol] ?? '', $row[$nameCol] ?? '');

            if ($name === '') {
                $this->problems[$line] = [__('Surname and name are both empty.')];

                continue;
            }

            $birth = $birthCol === null ? null : $this->cleanBirth($row[$birthCol] ?? null);

            if ($birth !== null && isset($seenBirth[$birth])) {
                $this->problems[$line] = [__('Birth entry number ":birth" appears more than once in the file.', ['birth' => $birth])];

                continue;
            }
            if ($birth !== null) {
                $seenBirth[$birth] = true;
            }

            $key = $this->nameKey($name);
            if (isset($seen[$key])) {
                $this->problems[$line] = [__('":name" appears more than once in the file.', ['name' => $name])];

                continue;
            }
            $seen[$key] = true;

            [$marks, $errors] = $this->readMarks($row);

            if ($errors !== []) {
                $this->problems[$line] = $errors;

                continue;
            }

            $student = $birth !== null ? ($byBirth[$birth] ?? null) : null;

            if ($student && $student->school_class_id !== $this->class->id) {
                $this->problems[$line] = [__('Birth entry number ":birth" belongs to a student in another class.', ['birth' => $birth])];

                continue;
            }

            $student ??= $existing[$key] ?? null;

            if ($student && $birth !== null && $student->birth_certificate_number !== null && $student->birth_certificate_number !== $birth) {
                $this->problems[$line] = [__('":name" already has a different birth entry number on record.', ['name' => $name])];

                continue;
            }

            $this->rows[$line] = [
                'student_id' => $student?->id,
                'name' => $name,
                'birth' => $birth,
                'marks' => $marks,
            ];
        }
    }

    /** @return array{subjects: array<int, array>, rows: array<string, array>, problems: array<string, array>} */
    public function plan(): array
    {
        return ['subjects' => $this->subjects, 'rows' => $this->rows, 'problems' => $this->problems];
    }

    public function headingProblem(): ?string
    {
        return $this->problems['heading'][0] ?? null;
    }

    /** @param list<string> $headings @param list<int> $skip */
    private function readSubjects(array $headings, array $skip): void
    {
        $known = Subject::all()->flatMap(fn (Subject $s) => [
            mb_strtolower($s->name) => $s->id,
            mb_strtolower($s->code) => $s->id,
        ]);
        $seen = [];

        foreach ($headings as $col => $heading) {
            if ($heading === '' || in_array($col, $skip, true)) {
                continue;
            }

            $key = mb_strtolower($heading);
            if (isset($seen[$key])) {
                $this->problems['heading'] = [__('The subject column ":name" appears twice.', ['name' => $heading])];
                $this->subjects = [];

                return;
            }
            $seen[$key] = true;

            $this->subjects[$col] = [
                'name' => $known->has($key) ? Subject::find($known[$key])->name : Str::title($heading),
                'subject_id' => $known[$key] ?? null,
            ];
        }
    }

    /** @return array{0: array<int, float>, 1: list<string>} */
    private function readMarks(array $row): array
    {
        $marks = [];
        $errors = [];

        foreach ($this->subjects as $col => $subject) {
            $value = $row[$col] ?? null;
            $value = is_string($value) ? trim($value) : $value;

            if ($value === null || $value === '') {
                continue;
            }

            if (! is_numeric($value) || $value < 0 || $value > 100) {
                $errors[] = __(':subject: ":value" is not a mark between 0 and 100.', [
                    'subject' => $subject['name'],
                    'value' => is_scalar($value) ? $value : '?',
                ]);

                continue;
            }

            $marks[$col] = round((float) $value, 2);
        }

        return [$marks, $errors];
    }

    /** @param list<string> $lower */
    private function findBirthColumn(array $lower): ?int
    {
        foreach ($lower as $col => $heading) {
            if (str_contains($heading, 'birth')) {
                return $col;
            }
        }

        return null;
    }

    private function cleanBirth(mixed $value): ?string
    {
        $value = is_float($value) ? number_format($value, 0, '', '') : trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function fullName(mixed $surname, mixed $name): string
    {
        $parts = [trim((string) $name), trim((string) $surname)];

        return Str::title(trim(preg_replace('/\s+/u', ' ', implode(' ', $parts))));
    }

    /** Order-independent key so "BANDA LUYANDA" matches "Luyanda Banda". */
    private function nameKey(string $name): string
    {
        $tokens = preg_split('/\s+/u', mb_strtolower(trim($name)), -1, PREG_SPLIT_NO_EMPTY);
        sort($tokens);

        return implode(' ', $tokens);
    }
}
