<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Guardian;
use App\Models\Mark;
use App\Models\Report;
use App\Models\Student;
use App\Models\Term;
use App\Support\Permissions;
use Illuminate\Http\Request;

/**
 * Role-aware home page: counts and links only for modules the user can open.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $cards = [];

        if ($user->can(Permissions::SETUP_MANAGE)) {
            $cards[] = [
                'label' => 'Active academic year',
                'value' => AcademicYear::where('is_active', true)->value('name') ?? 'None set',
                'href' => route('setup.index'),
            ];
        }

        if ($user->can(Permissions::STUDENTS_MANAGE)) {
            $cards[] = [
                'label' => 'Students',
                'value' => Student::count(),
                'href' => route('students.index'),
            ];
        }

        if ($user->can(Permissions::GUARDIANS_MANAGE)) {
            $cards[] = [
                'label' => 'Guardians',
                'value' => Guardian::count(),
                'href' => route('guardians.index'),
            ];
        }

        if ($user->can(Permissions::MARKS_ENTER)) {
            $cards[] = [
                'label' => 'Your assignments',
                'value' => Assignment::where('teacher_id', $user->id)->count(),
                'href' => route('marks.index'),
            ];
        }

        if ($user->can(Permissions::REPORTS_COMPILE) || $user->can(Permissions::REPORTS_APPROVE)) {
            $progress = $this->termProgress($user);
        } else {
            $progress = null;
        }

        if ($user->can(Permissions::PORTAL_REPORTS_VIEW)) {
            $guardian = Guardian::where('user_id', $user->id)->first();
            $cards[] = [
                'label' => 'Linked children',
                'value' => $guardian ? $guardian->students()->count() : 0,
                'href' => route('portal.index'),
            ];
        }

        return view('dashboard', [
            'cards' => $cards,
            'progress' => $progress,
        ]);
    }

    /**
     * Term publishing progress + blockers for the latest term.
     * Approvers see the whole term; teachers see only their own classes.
     */
    private function termProgress($user): ?array
    {
        $term = Term::with('academicYear')->orderByDesc('id')->first();

        if (! $term) {
            return null;
        }

        $isApprover = $user->can(Permissions::REPORTS_APPROVE);

        $studentQuery = Student::query();

        if (! $isApprover) {
            $classIds = Assignment::where('teacher_id', $user->id)->distinct()->pluck('school_class_id');
            $studentQuery->whereIn('school_class_id', $classIds);
        }

        $students = $studentQuery->with('schoolClass')->orderBy('name')->get();
        $studentIds = $students->pluck('id');

        $byStatus = Report::where('term_id', $term->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('status');

        $compiled = $byStatus->get(Report::COMPILED, collect());
        $approved = $byStatus->get(Report::APPROVED, collect());
        $publishedCount = $byStatus->get(Report::PUBLISHED, collect())->count();
        $total = max($students->count(), 1);

        $markedStudentIds = Mark::where('term_id', $term->id)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('score')
            ->distinct()
            ->pluck('student_id');

        $missingMarks = $students->whereNotIn('id', $markedStudentIds)->values();

        $averages = Report::where('term_id', $term->id)
            ->whereIn('student_id', $studentIds)
            ->whereNotNull('average')
            ->pluck('average');

        $missingMarksLine = null;

        if ($missingMarks->isNotEmpty()) {
            $shown = $missingMarks->take(5);
            $missingMarksLine = 'Missing marks: '.$shown->map(fn ($s) => $s->name)->join(', ');

            if ($missingMarks->count() > $shown->count()) {
                $missingMarksLine .= ' and '.($missingMarks->count() - $shown->count()).' more';
            }

            $missingMarksLine .= '.';
        }

        return [
            'term' => $term,
            'total' => $students->count(),
            'compiled' => $compiled->count(),
            'approved' => $approved->count(),
            'published' => $publishedCount,
            'publishedPct' => (int) round($publishedCount / $total * 100),
            'average' => $averages->isNotEmpty() ? round($averages->avg(), 1) : null,
            'missingMarksLine' => $missingMarksLine,
            'missingMarksCount' => $missingMarks->count(),
            'missingTeacherRemarks' => $compiled->whereNull('class_teacher_comment')->count(),
            'missingHeadRemarks' => $approved->whereNull('principal_comment')->count(),
            'reportsUrl' => route('reports.index', ['term' => $term->id]),
        ];
    }
}
