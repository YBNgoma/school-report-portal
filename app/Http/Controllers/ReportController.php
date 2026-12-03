<?php

namespace App\Http\Controllers;

use App\Jobs\GenerateClassReportsPdf;
use App\Models\Attendance;
use App\Models\AuditLog;
use App\Models\Mark;
use App\Models\Report;
use App\Models\ReportBatch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Term;
use App\Services\ReportPdfService;
use App\Support\Roles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $term = $request->filled('term') ? Term::with('academicYear')->find($request->query('term')) : null;

        $user = $request->user();

        // Admins record attendance for any class; class teachers for the classes they teach.
        $attendanceClasses = $term
            ? SchoolClass::with('students')
                ->when(! $user->hasRole(Roles::ADMIN), fn ($q) => $q->where('class_teacher_id', $user->id))
                ->orderBy('name')
                ->get()
            : collect();

        return view('reports.index', [
            'terms' => Term::with('academicYear')->orderBy('id')->get(),
            'selectedTerm' => $term,
            'reports' => $term
                ? Report::with('student.schoolClass')->where('term_id', $term->id)
                    ->get()
                    ->sortBy('student.name')
                : collect(),
            'attendanceClasses' => $attendanceClasses,
            'attendance' => $term
                ? Attendance::where('term_id', $term->id)->get()->keyBy('student_id')
                : collect(),
            'reportBatches' => $term
                ? ReportBatch::with('schoolClass')->where('term_id', $term->id)
                    ->where('user_id', $user->id)
                    ->latest()
                    ->get()
                : collect(),
        ]);
    }

    /**
     * Compile (or recompile) a draft report from the student's marks for the term.
     * Approved and published reports are locked.
     */
    public function compile(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
        ]);

        $term = Term::findOrFail($data['term_id']);
        $students = Student::all();
        $withoutMarks = [];

        foreach ($students as $student) {
            $existing = Report::where('student_id', $student->id)->where('term_id', $term->id)->first();

            if ($existing && in_array($existing->status, [Report::APPROVED, Report::PUBLISHED], true)) {
                continue;
            }

            $markCount = Mark::where('student_id', $student->id)
                ->where('term_id', $term->id)
                ->whereNotNull('score')
                ->count();

            if ($markCount === 0) {
                $withoutMarks[] = $student->name;
            }

            $average = Mark::where('student_id', $student->id)
                ->where('term_id', $term->id)
                ->whereNotNull('score')
                ->avg('score');

            Report::updateOrCreate(
                ['student_id' => $student->id, 'term_id' => $term->id],
                [
                    'status' => Report::COMPILED,
                    'average' => $average !== null ? round($average, 2) : null,
                    'compiled_at' => now(),
                ],
            );
        }

        AuditLog::record('report.compiled', "Compiled reports for {$term->name}", $term);

        $message = __('Reports compiled.');

        if ($withoutMarks !== []) {
            $listed = implode(', ', array_slice($withoutMarks, 0, 5));
            $extra = count($withoutMarks) > 5 ? __(' and :count more', ['count' => count($withoutMarks) - 5]) : '';
            $message .= ' '.__('No marks yet for: :names:extra.', ['names' => $listed, 'extra' => $extra]);
        }

        return redirect()->route('reports.index', ['term' => $term->id])
            ->with('status', $message);
    }

    /**
     * Download one report card as PDF, laid out like docs/sample-report.pdf.
     */
    public function pdf(Report $report)
    {
        $payload = app(ReportPdfService::class)->payload($report);

        $pdf = Pdf::loadView('reports.pdf', $payload)->setPaper('a4');

        return $pdf->download('report-'.$payload['student']->admission_number.'-term-'.$report->term_id.'.pdf');
    }

    /**
     * Queue "download all reports for one class" as a ZIP of per-student PDFs. Allowed
     * for admins and the class's own class teacher, like attendance.
     */
    public function requestBulkPdf(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
        ]);

        $class = SchoolClass::findOrFail($data['school_class_id']);
        abort_unless(
            $request->user()->hasRole(Roles::ADMIN) || $class->class_teacher_id === $request->user()->id,
            403,
        );

        $batch = ReportBatch::create([
            'user_id' => $request->user()->id,
            'term_id' => $data['term_id'],
            'school_class_id' => $class->id,
            'status' => ReportBatch::STATUS_QUEUED,
        ]);

        AuditLog::record('report.bulk_requested', "Requested all reports for {$class->name} as a ZIP", $batch);

        GenerateClassReportsPdf::dispatch($batch->id, (int) $data['term_id'], (int) $class->id, $request->user()->id);

        return redirect()
            ->route('reports.index', ['term' => $data['term_id']])
            ->with('status', __(
                'Preparing the PDF for :class. A notification appears here when it is ready.',
                ['class' => $class->name],
            ));
    }

    /**
     * Download a finished bulk PDF; only its requester (or an admin) may.
     */
    public function downloadBulkPdf(ReportBatch $batch)
    {
        $user = request()->user();
        abort_unless($user->id === $batch->user_id || $user->hasRole(Roles::ADMIN), 403);
        abort_unless($batch->status === ReportBatch::STATUS_READY && $batch->file_path, 404);

        return Storage::disk('local')->download(
            $batch->file_path,
            sprintf('reports-%s-%s.zip', Str::slug($batch->schoolClass->name), $batch->term_id),
        );
    }

    /**
     * Save attendance (days present / days total) per student for a term.
     * Admins can record it for any class; class teachers only for their own class.
     */
    public function attendance(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'days_total' => ['required', 'integer', 'min:0', 'max:400'],
            'days_present' => ['required', 'array'],
            'days_present.*' => ['nullable', 'integer', 'min:0', 'max:400'],
        ]);

        $class = SchoolClass::findOrFail($data['school_class_id']);
        abort_unless(
            $request->user()->hasRole(Roles::ADMIN) || $class->class_teacher_id === $request->user()->id,
            403,
        );

        $students = $class->students()->pluck('id')->all();

        foreach ($data['days_present'] as $studentId => $present) {
            if (! in_array((int) $studentId, $students, true) || $present === null || $present === '') {
                continue;
            }

            Attendance::updateOrCreate(
                ['student_id' => (int) $studentId, 'term_id' => $data['term_id']],
                [
                    'days_present' => min((int) $present, (int) $data['days_total']),
                    'days_total' => $data['days_total'],
                ],
            );
        }

        AuditLog::record('attendance.saved', "Saved attendance for {$class->name}", $class);

        return redirect()->route('reports.index', ['term' => $data['term_id']])
            ->with('status', __('Attendance saved.'));
    }

    /**
     * Short remark for a mark, matching the bands in the sample report.
     */
    public static function commentFor(float $score): string
    {
        return match (true) {
            $score >= 85 => 'Outstanding',
            $score >= 75 => 'Very Good',
            $score >= 60 => 'Good',
            default => 'Needs Improvement',
        };
    }

    /**
     * Save teacher/head comments on a report card.
     * Class teachers (or admins) may write the class-teacher comment;
     * only staff with report approval rights may write the principal comment.
     * Published reports are locked.
     */
    public function remarks(Request $request, Report $report)
    {
        if ($report->status === Report::PUBLISHED) {
            return back()->withErrors(['status' => __('Published reports are locked.')]);
        }

        $data = $request->validate([
            'class_teacher_comment' => ['nullable', 'string', 'max:1000'],
            'principal_comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->load('student.schoolClass');
        $user = $request->user();
        $isAdmin = $user->hasRole(Roles::ADMIN);
        $isClassTeacher = $report->student->schoolClass
            && (int) $report->student->schoolClass->class_teacher_id === (int) $user->id;

        $canTeacher = $user->can(\App\Support\Permissions::MARKS_ENTER) && ($isAdmin || $isClassTeacher);
        $canHead = $user->can(\App\Support\Permissions::REPORTS_APPROVE);
        abort_unless($canTeacher || $canHead, 403);

        $update = [];

        if ($canTeacher && array_key_exists('class_teacher_comment', $data)) {
            $comment = trim((string) $data['class_teacher_comment']);
            $update['class_teacher_comment'] = $comment === '' ? null : $comment;
        }

        if ($canHead && array_key_exists('principal_comment', $data)) {
            $comment = trim((string) $data['principal_comment']);
            $update['principal_comment'] = $comment === '' ? null : $comment;
        }

        if ($update !== []) {
            $report->update($update);
            AuditLog::record('report.remarks.updated', "Updated remarks for student {$report->student_id}", $report);
        }

        return back()->with('status', __('Report remarks saved.'));
    }

    /**
     * Approve every compiled report for a term in one go.
     */
    public function approveAll(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
        ]);

        $reports = Report::where('term_id', $data['term_id'])
            ->where('status', Report::COMPILED)
            ->get();

        foreach ($reports as $report) {
            $report->update(['status' => Report::APPROVED, 'approved_at' => now()]);
        }

        AuditLog::record('report.approved.bulk', "Bulk-approved {$reports->count()} reports for term {$data['term_id']}");

        return back()->with('status', __('Approved :count report(s).', ['count' => $reports->count()]));
    }

    /**
     * Publish every approved report for a term in one go.
     */
    public function publishAll(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
        ]);

        $reports = Report::where('term_id', $data['term_id'])
            ->where('status', Report::APPROVED)
            ->get();

        foreach ($reports as $report) {
            $report->update(['status' => Report::PUBLISHED, 'published_at' => now()]);
        }

        AuditLog::record('report.published.bulk', "Bulk-published {$reports->count()} reports for term {$data['term_id']}");

        return back()->with('status', __('Published :count report(s).', ['count' => $reports->count()]));
    }

    /**
     * Class position for a student in a term: 1 + number of classmates
     * in the same class with a strictly higher compiled average.
     *
     * @return array{0: ?int, 1: int} [position or null, class size]
     */
    public static function positionFor(Student $student, Term $term): array
    {
        $classSize = Student::where('school_class_id', $student->school_class_id)->count();

        $average = Report::where('student_id', $student->id)
            ->where('term_id', $term->id)
            ->value('average');

        if ($average === null) {
            return [null, $classSize];
        }

        $ahead = Report::where('term_id', $term->id)
            ->where('average', '>', $average)
            ->whereHas('student', fn ($q) => $q->where('school_class_id', $student->school_class_id))
            ->count();

        return [$ahead + 1, $classSize];
    }

    public function approve(Report $report)
    {
        if ($report->status !== Report::COMPILED) {
            return back()->withErrors(['status' => __('Only compiled reports can be approved.')]);
        }

        $report->update(['status' => Report::APPROVED, 'approved_at' => now()]);
        AuditLog::record('report.approved', "Approved report for student {$report->student_id}", $report);

        return back()->with('status', __('Report approved.'));
    }

    public function publish(Report $report)
    {
        if ($report->status !== Report::APPROVED) {
            return back()->withErrors(['status' => __('Only approved reports can be published.')]);
        }

        $report->update(['status' => Report::PUBLISHED, 'published_at' => now()]);
        AuditLog::record('report.published', "Published report for student {$report->student_id}", $report);

        return back()->with('status', __('Report published.'));
    }
}
