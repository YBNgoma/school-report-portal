<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Mark;
use App\Models\Report;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Services\ReportPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportOnePageTest extends TestCase
{
    use RefreshDatabase;

    #[\PHPUnit\Framework\Attributes\DataProvider("subjectCounts")]
    public function test_report_card_is_one_page_after_the_two_cover_pages(int $subjects): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $teacher = User::factory()->create();
        $year = AcademicYear::factory()->create();
        $term = Term::factory()->forYear($year, 'Term 1')->create();
        $class = SchoolClass::factory()->forYear($year, '4A')->taughtBy($teacher->id)->create();
        $student = Student::factory()->create(['school_class_id' => $class->id]);

        for ($i = 0; $i < $subjects; $i++) {
            $assignment = Assignment::factory()->forClass($class)
                ->forSubject(Subject::factory()->create())->taughtBy($teacher->id)->create();
            Mark::create(['student_id' => $student->id, 'assignment_id' => $assignment->id, 'term_id' => $term->id, 'score' => 40 + $i * 3]);
        }

        $report = Report::create(['student_id' => $student->id, 'term_id' => $term->id, 'status' => Report::COMPILED, 'average' => 61.5, 'compiled_at' => now()]);

        $output = Pdf::setPaper('a4')->loadView('reports.pdf', app(ReportPdfService::class)->payload($report))->output();

        $this->assertSame(3, preg_match_all('/\/Type\s*\/Page\b(?!s)/', $output));
    }

    public static function subjectCounts(): array
    {
        return [[4], [6], [7], [10], [11], [14], [18]];
    }

    public function test_subjects_without_a_mark_are_left_off_the_report(): void
    {
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $teacher = User::factory()->create();
        $year = AcademicYear::factory()->create();
        $term = Term::factory()->forYear($year, 'Term 1')->create();
        $class = SchoolClass::factory()->forYear($year, '4A')->taughtBy($teacher->id)->create();
        $student = Student::factory()->create(['school_class_id' => $class->id]);

        $marked = Assignment::factory()->forClass($class)->forSubject(Subject::factory()->create(['name' => 'Maths']))->taughtBy($teacher->id)->create();
        Assignment::factory()->forClass($class)->forSubject(Subject::factory()->create(['name' => 'Art']))->taughtBy($teacher->id)->create();
        Mark::create(['student_id' => $student->id, 'assignment_id' => $marked->id, 'term_id' => $term->id, 'score' => 70]);

        $report = Report::create(['student_id' => $student->id, 'term_id' => $term->id, 'status' => Report::COMPILED, 'average' => 70, 'compiled_at' => now()]);

        $this->assertSame(['Maths'], app(ReportPdfService::class)->payload($report)['subjects']->pluck('name')->all());
    }
}
