<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV export and import of student records. The export always includes the
 * birth-certificate ID (for parent sign-in); the import accepts files with
 * or without that column so older exports keep working.
 */
class StudentTransferController extends Controller
{
    private const HEADERS = ['admission_number', 'name', 'date_of_birth', 'birth_certificate_number'];

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, self::HEADERS);

            Student::orderBy('name')->each(function (Student $student) use ($handle) {
                fputcsv($handle, [
                    $student->admission_number,
                    $student->name,
                    $student->date_of_birth?->format('Y-m-d'),
                    $student->birth_certificate_number,
                ]);
            });

            fclose($handle);
        }, 'students.csv', ['Content-Type' => 'text/csv']);
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);

        $header = $header === false ? null : array_map('trim', $header);
        $columns = match ($header) {
            self::HEADERS => self::HEADERS,
            array_slice(self::HEADERS, 0, 3) => array_slice(self::HEADERS, 0, 3),
            default => null,
        };

        if ($columns === null) {
            fclose($handle);

            return back()->withErrors(['file' => __(
                'The first row must be: admission_number, name, date_of_birth, optionally followed by birth_certificate_number.',
            )]);
        }

        $created = 0;
        $skipped = 0;

        while (($row = fgetcsv($handle)) !== false) {
            $data = array_combine($columns, array_pad(array_map('trim', $row), count($columns), null));

            $validator = Validator::make($data, [
                'admission_number' => ['required', 'string', 'max:50', 'unique:students,admission_number'],
                'name' => ['required', 'string', 'max:100'],
                'date_of_birth' => ['nullable', 'date', 'before:today'],
                // Same document layout as the manual student form:
                // two digits, dash, seven digits, any letter or digit, two digits.
                'birth_certificate_number' => [
                    'nullable', 'string', 'max:20',
                    'regex:/^[0-9]{2}-[0-9]{7}[A-Za-z0-9][0-9]{2}$/',
                    'unique:students,birth_certificate_number',
                ],
            ], [
                'birth_certificate_number.regex' => __(
                    'The birth-certificate ID must look like 12-3456789A99 (two digits, a dash, seven digits, any letter or digit, two digits).',
                ),
            ]);

            if ($validator->fails()) {
                $skipped++;

                continue;
            }

            Student::create([
                'admission_number' => $data['admission_number'],
                'name' => $data['name'],
                'date_of_birth' => $data['date_of_birth'] ?: null,
                'birth_certificate_number' => ($data['birth_certificate_number'] ?? null) ?: null,
            ]);
            $created++;
        }

        fclose($handle);

        AuditLog::record('students.imported', "Imported {$created} students, skipped {$skipped}");

        return redirect()->route('students.index')
            ->with('status', __('Imported :created students, skipped :skipped.', ['created' => $created, 'skipped' => $skipped]));
    }
}
