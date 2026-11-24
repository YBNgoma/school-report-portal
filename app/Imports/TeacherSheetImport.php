<?php

namespace App\Imports;

use App\Models\Subject;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Teachers sheet: name, email, subjects (optional, comma-separated
 * subject names or codes). A row whose email already exists updates
 * that user and keeps its existing roles.
 */
class TeacherSheetImport extends RowSheetImport
{
    public const HEADERS = ['name', 'email', 'subjects'];

    protected function requiredHeadings(): array
    {
        return ['name', 'email'];
    }

    protected function data(array $row): array
    {
        return [
            'name' => (string) ($row['name'] ?? ''),
            'email' => (string) ($row['email'] ?? ''),
            'subjects' => ($row['subjects'] ?? null) ?: null,
        ];
    }

    protected function rules(array $data): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255'],
            'subjects' => [
                'nullable', 'string', 'max:500',
                function (string $attribute, mixed $value, \Closure $fail) {
                    foreach ($this->unknownSubjects((string) $value) as $name) {
                        $fail(__('No subject is called :subject.', ['subject' => $name]));
                    }
                },
            ],
        ];
    }

    public function persist(array $data): void
    {
        $user = User::firstOrCreate(
            ['email' => $data['email']],
            ['name' => $data['name'], 'password' => Hash::make(Str::password())],
        );

        if (! $user->hasRole(Roles::TEACHER)) {
            $user->assignRole(Roles::TEACHER);
        }

        if ($data['subjects']) {
            $user->subjects()->sync($this->resolveSubjects((string) $data['subjects']));
        }
    }

    /** @return list<string> subject names the school does not have */
    private function unknownSubjects(string $subjects): array
    {
        $wanted = $this->split($subjects);

        if ($wanted->isEmpty()) {
            return [];
        }

        $known = Subject::all()
            ->flatMap(fn (Subject $s) => [$s->name, $s->code])
            ->map(fn (string $value) => mb_strtolower($value));

        return $wanted->diff($known)->values()->all();
    }

    /** @return list<int> subject ids named (by name or code) in the row */
    private function resolveSubjects(string $subjects): array
    {
        $wanted = $this->split($subjects);

        return Subject::all()
            ->filter(
                fn (Subject $s) => $wanted->intersect([mb_strtolower($s->name), mb_strtolower($s->code)])->isNotEmpty(),
            )
            ->pluck('id')
            ->values()
            ->all();
    }

    private function split(string $subjects): \Illuminate\Support\Collection
    {
        return collect(explode(',', $subjects))
            ->map(fn (string $part) => mb_strtolower(trim($part)))
            ->filter()
            ->values();
    }
}
