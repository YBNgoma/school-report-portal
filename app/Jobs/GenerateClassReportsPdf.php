<?php

namespace App\Jobs;

use App\Models\Report;
use App\Models\ReportBatch;
use App\Models\Student;
use App\Notifications\BulkReportsReady;
use App\Services\ReportPdfService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;

/**
 * Renders every compiled/approved/published report for one class and term
 * into a single PDF (one page per student) and alerts the requester.
 */
class GenerateClassReportsPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(
        private readonly int $reportBatchId,
        private readonly int $termId,
        private readonly int $classId,
    ) {
    }

    public function handle(ReportPdfService $pdfService): void
    {
        $batch = ReportBatch::with(['user', 'schoolClass', 'term'])->findOrFail($this->reportBatchId);

        $cards = Student::where('school_class_id', $this->classId)
            ->orderBy('name')
            ->get()
            ->map(fn (Student $student) => Report::where('student_id', $student->id)
                ->where('term_id', $this->termId)
                ->whereIn('status', [Report::COMPILED, Report::APPROVED, Report::PUBLISHED])
                ->first())
            ->filter()
            ->map(fn (Report $report) => $pdfService->payload($report))
            ->values();

        if ($cards->isEmpty()) {
            $batch->update(['status' => ReportBatch::STATUS_FAILED]);

            return;
        }

        $pdf = Pdf::setPaper('a4')->loadView('reports.bulk-pdf', ['cards' => $cards->all()]);

        $path = 'report-batches/report-batch-'.$batch->id.'-'.now()->format('YmdHis').'.pdf';
        Storage::disk('local')->put($path, $pdf->output());

        $batch->update(['status' => ReportBatch::STATUS_READY, 'file_path' => $path]);

        $batch->user->notify(new BulkReportsReady($batch));
    }

    public function failed(\Throwable $e): void
    {
        ReportBatch::whereKey($this->reportBatchId)->update(['status' => ReportBatch::STATUS_FAILED]);
    }
}
