<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Guardian;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;

class SetupDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! AcademicYear::where('name', '2026/2027')->exists()) {
            $year = AcademicYear::create([
                'name' => '2026/2027',
                'start_date' => '2026-09-01',
                'end_date' => '2027-07-31',
                'is_active' => true,
            ]);

            foreach (['Term 1', 'Term 2', 'Term 3'] as $i => $term) {
                $month = [9, 1, 4][$i];
                $yearOfStart = $i === 0 ? 2026 : 2027;

                $year->terms()->create([
                    'name' => $term,
                    'start_date' => sprintf('%d-%02d-01', $yearOfStart, $month),
                    'end_date' => sprintf('%d-%02d-30', $month <= 4 ? $yearOfStart : $yearOfStart, $month == 9 ? 12 : ($month + 2)),
                ]);
            }

            $teacher = User::whereEmail('teacher@example.com')->first();

            $subjects = collect([
                ['name' => 'Mathematics', 'code' => 'MATH'],
                ['name' => 'English', 'code' => 'ENG'],
                ['name' => 'Science', 'code' => 'SCI'],
                ['name' => 'History', 'code' => 'HIST'],
            ])->map(fn (array $s) => Subject::create($s));

            foreach (['Grade 7A', 'Grade 8A'] as $name) {
                $class = SchoolClass::create([
                    'academic_year_id' => $year->id,
                    'name' => $name,
                    'class_teacher_id' => $teacher?->id,
                ]);

                foreach ($subjects as $subject) {
                    Assignment::create([
                        'school_class_id' => $class->id,
                        'subject_id' => $subject->id,
                        'teacher_id' => $teacher?->id,
                    ]);
                }
            }
        }

        $this->backfillDemoTeachers();
        $this->seedGuardianDemo();
    }

    /**
     * Keep demo class/assignment teacher links intact on re-seeds
     * (the initial block only runs once when the year is created).
     */
    private function backfillDemoTeachers(): void
    {
        $teacher = User::whereEmail('teacher@example.com')->first();

        if (! $teacher) {
            return;
        }

        SchoolClass::whereIn('name', ['Grade 7A', 'Grade 8A'])
            ->whereNull('class_teacher_id')
            ->update(['class_teacher_id' => $teacher->id]);

        Assignment::whereNull('teacher_id')->update(['teacher_id' => $teacher->id]);
    }

    /**
     * Two demo students with birth-certificate IDs (used for parent sign-in),
     * and a guardian record wired to the demo guardian account.
     */
    private function seedGuardianDemo(): void
    {
        $classes = SchoolClass::whereIn('name', ['Grade 7A', 'Grade 8A'])->pluck('id', 'name');

        $thabo = Student::firstOrCreate(
            ['admission_number' => 'ADM-DEMO-1'],
            [
                'birth_certificate_number' => '00-0000001X00',
                'name' => 'Thabo Mokoena',
                'date_of_birth' => '2013-03-14',
                'school_class_id' => $classes->get('Grade 7A'),
            ],
        );

        Student::firstOrCreate(
            ['admission_number' => 'ADM-DEMO-2'],
            [
                'birth_certificate_number' => '00-0000002B34',
                'name' => 'Lerato Dlamini',
                'date_of_birth' => '2012-08-02',
                'school_class_id' => $classes->get('Grade 8A'),
            ],
        );

        $guardianUser = User::whereEmail('guardian@example.com')->first();

        if ($guardianUser && ! Guardian::where('user_id', $guardianUser->id)->exists()) {
            $guardian = Guardian::create([
                'user_id' => $guardianUser->id,
                'name' => 'Grace Mokoena',
            ]);
            $guardian->students()->syncWithoutDetaching([$thabo->id => ['relationship' => 'Mother']]);
        }
    }
}
