<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Guardian;
use App\Models\Report;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Parent portal: guardians see published reports for their linked children.
 */
class PortalController extends Controller
{
    public function index(Request $request)
    {
        $guardian = Guardian::where('user_id', $request->user()->id)->first();

        $reports = $guardian
            ? Report::with(['student.schoolClass', 'term.academicYear'])
                ->where('status', Report::PUBLISHED)
                ->whereIn('student_id', $guardian->students()->select('students.id'))
                ->get()
                ->sortBy([['student.name', 'asc'], ['term.id', 'asc']])
            : collect();

        $attendances = $reports->isNotEmpty()
            ? Attendance::whereIn('student_id', $reports->pluck('student_id')->unique())
                ->whereIn('term_id', $reports->pluck('term_id')->unique())
                ->get()
                ->keyBy(fn (Attendance $a) => $a->student_id.'_'.$a->term_id)
            : collect();

        // Term-on-term trend per report (vs the child's previous published term).
        $trends = [];
        foreach ($reports->groupBy('student_id') as $studentReports) {
            $previous = null;
            foreach ($studentReports as $report) {
                $trends[$report->id] = $previous !== null && $report->average !== null
                    ? round((float) $report->average - (float) $previous, 1)
                    : null;
                $previous = $report->average ?? $previous;
            }
        }

        return view('portal.index', [
            'guardian' => $guardian,
            'reports' => $reports,
            'grouped' => $reports->groupBy('student_id'),
            'attendances' => $attendances,
            'trends' => $trends,
        ]);
    }

    /**
     * Printable summary of one published report for a linked child.
     */
    public function show(Request $request, Report $report)
    {
        $report->load(['student.schoolClass.classTeacher', 'term.academicYear']);

        $guardian = Guardian::where('user_id', $request->user()->id)->first();

        $linked = $guardian
            && $guardian->students()->where('students.id', $report->student_id)->exists();

        if (! $linked || $report->status !== Report::PUBLISHED) {
            throw new NotFoundHttpException;
        }

        [$position, $classSize] = ReportController::positionFor($report->student, $report->term);

        $attendance = Attendance::where('student_id', $report->student_id)
            ->where('term_id', $report->term_id)
            ->first();

        return view('portal.show', [
            'report' => $report,
            'student' => $report->student,
            'position' => $position,
            'classSize' => $classSize,
            'attendance' => $attendance,
            'attendancePct' => $attendance && $attendance->days_total
                ? (int) round($attendance->days_present / $attendance->days_total * 100)
                : null,
            'band' => $report->average === null
                ? '—'
                : ReportController::commentFor((float) $report->average),
        ]);
    }

    /**
     * Download a published report, only for a guardian linked to its student.
     */
    public function pdf(Request $request, Report $report)
    {
        $guardian = Guardian::where('user_id', $request->user()->id)->first();

        $linked = $guardian
            && $guardian->students()->where('students.id', $report->student_id)->exists();

        if (! $linked || $report->status !== Report::PUBLISHED) {
            throw new NotFoundHttpException;
        }

        return app(ReportController::class)->pdf($report);
    }
}
