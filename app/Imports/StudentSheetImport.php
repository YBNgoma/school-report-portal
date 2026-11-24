<?php

namespace App\Imports;

use App\Models\Student;

/**
 * Students sheet: admission_number, name, date_of_birth (optional),
 * birth_certificate_number (optional). A row whose admission number
 * already exists updates that student instead of failing.
 */
class StudentSheetImport extends RowSheetImport
{
    public const HEADERS = ['admission_number', 'name', 'date_of_birth', 'birth_certificate_number'];

    /** Birth certificate ID is optional in older exports, so it is not required here. */
    protected function requiredHeadings(): array
    {
        return ['admission_number', 'name'];
    }

    protected function data(array $row): array
    {
        return [
            'admission_number' => (string) ($row['admission_number'] ?? ''),
            'name' => (string) ($row['name'] ?? ''),
            'date_of_birth' => ($row['date_of_birth'] ?? null) ?: null,
            'birth_certificate_number' => ($row['birth_certificate_number'] ?? null) ?: null,
        ];
    }

    protected function rules(array $data): array
    {
        return [
            'admission_number' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'birth_certificate_number' => [
                'nullable', 'string', 'max:20',
                // Same document layout as the manual student form:
                // two digits, dash, seven digits, any letter or digit, two digits.
                'regex:/^[0-9]{2}-[0-9]{7}[A-Za-z0-9][0-9]{2}$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($data) {
                    $owner = Student::query()
                        ->where($attribute, $value)
                        ->where('admission_number', '!=', $data['admission_number'])
                        ->first();

                    if ($owner) {
                        $fail(__('The birth-certificate ID is already used by :admission.', [
                            'admission' => $owner->admission_number,
                        ]));
                    }
                },
            ],
        ];
    }

    public function persist(array $data): void
    {
        Student::updateOrCreate(
            ['admission_number' => $data['admission_number']],
            [
                'name' => $data['name'],
                'date_of_birth' => $data['date_of_birth'],
                'birth_certificate_number' => $data['birth_certificate_number'],
            ],
        );
    }
}
