<?php

namespace App\Services;

use App\Http\Controllers\ReportController;
use App\Models\Assignment;
use App\Models\Mark;
use App\Models\Report;
use App\Models\ReportTemplate;
use App\Models\Student;
use App\Models\Term;
/**
 * Builds the data that reports/pdf.blade.php needs for one report card.
 * Shared by the single-report download and the queued bulk class PDF.
 */
class ReportPdfService
{
    /** @return array<string, mixed> view data for reports/pdf.blade.php */
    public function payload(Report $report): array
    {
        $report->load(['student.schoolClass.classTeacher', 'term.academicYear']);

        $student = $report->student;
        $class = $student->schoolClass;
        $subjects = $class
            ? Assignment::with(['subject', 'teacher'])
                ->where('school_class_id', $class->id)
                ->get()
                ->sortBy('subject.name')
                ->map(function (Assignment $assignment) use ($student, $report) {
                    $mark = Mark::where('student_id', $student->id)
                        ->where('term_id', $report->term_id)
                        ->where('assignment_id', $assignment->id)
                        ->first(['score', 'teacher_comment']);

                    $score = $mark?->score;

                    return [
                        'name' => $assignment->subject->name,
                        'code' => $assignment->subject->code,
                        'teacher' => $assignment->teacher?->name,
                        'score' => $score,
                        'comment' => $mark?->teacher_comment
                            ?: ($score === null ? null : ReportController::commentFor((float) $score)),
                    ];
                })
                ->filter(fn (array $subject) => $subject['score'] !== null)
                ->values()
            : collect();

        [$position, $classSize] = $this->positionFor($student, $report->term);

        return [
            'report' => $report,
            'student' => $student,
            'class' => $class,
            'term' => $report->term,
            'year' => $report->term->academicYear,
            'subjects' => $subjects,
            'preparedBy' => $class?->classTeacher?->name,
            'attendance' => $student->attendances()->where('term_id', $report->term_id)->first(),
            'sections' => collect(ReportTemplate::current()->sections ?? []),
            'date' => ($report->compiled_at ?? now())->format('j F Y'),
            'position' => $position,
            'classSize' => $classSize,
        ];
    }

    /**
     * Class position lives in ReportController::positionFor (also used by
     * the parent portal): 1 + number of classmates with a strictly higher
     * compiled average, so ties share a position.
     *
     * @return array{0: ?int, 1: int} [position or null, class size]
     */
    private function positionFor(Student $student, Term $term): array
    {
        return ReportController::positionFor($student, $term);
    }
}
