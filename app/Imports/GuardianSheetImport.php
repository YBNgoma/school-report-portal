<?php

namespace App\Imports;

use App\Models\Guardian;
use App\Models\Student;

/**
 * Guardians sheet: name, phone, email, admission_number (optional
 * child link), relationship (optional). A row with a phone number that
 * already exists updates that guardian instead of creating a duplicate.
 */
class GuardianSheetImport extends RowSheetImport
{
    public const HEADERS = ['name', 'phone', 'email', 'admission_number', 'relationship'];

    protected function requiredHeadings(): array
    {
        return ['name'];
    }

    protected function data(array $row): array
    {
        return [
            'name' => (string) ($row['name'] ?? ''),
            'phone' => ($row['phone'] ?? null) ?: null,
            'email' => ($row['email'] ?? null) ?: null,
            'admission_number' => ($row['admission_number'] ?? null) ?: null,
            'relationship' => ($row['relationship'] ?? null) ?: null,
        ];
    }

    protected function rules(array $data): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'admission_number' => [
                'nullable', 'string', 'max:50',
                function (string $attribute, mixed $value, \Closure $fail) {
                    if ($value !== null && ! Student::where($attribute, $value)->exists()) {
                        $fail(__('No student has admission number :admission.', ['admission' => $value]));
                    }
                },
            ],
            'relationship' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function persist(array $data): void
    {
        $guardian = Guardian::updateOrCreate(
            $data['phone'] ? ['phone' => $data['phone']] : [],
            ['name' => $data['name'], 'email' => $data['email']],
        );

        if ($data['admission_number']) {
            $student = Student::where('admission_number', $data['admission_number'])->firstOrFail();

            if ($guardian->students()->whereKey($student->id)->exists()) {
                $guardian->students()->updateExistingPivot(
                    $student->id,
                    ['relationship' => $data['relationship']],
                );
            } else {
                $guardian->students()->attach($student->id, ['relationship' => $data['relationship']]);
            }
        }
    }
}
