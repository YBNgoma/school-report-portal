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
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Renders every compiled/approved/published report for one class and term
 * into a ZIP holding one PDF per student and alerts the requester.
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

        $reports = Student::where('school_class_id', $this->classId)
            ->orderBy('name')
            ->get()
            ->map(fn (Student $student) => Report::where('student_id', $student->id)
                ->where('term_id', $this->termId)
                ->whereIn('status', [Report::COMPILED, Report::APPROVED, Report::PUBLISHED])
                ->first())
            ->filter()
            ->values();

        if ($reports->isEmpty()) {
            $batch->update(['status' => ReportBatch::STATUS_FAILED]);

            return;
        }

        $path = 'report-batches/report-batch-'.$batch->id.'-'.now()->format('YmdHis').'.zip';
        Storage::disk('local')->makeDirectory('report-batches');
        $zipPath = Storage::disk('local')->path($path);

        $zip = new ZipArchive;
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException("Could not create ZIP at {$zipPath}");
        }

        foreach ($reports as $report) {
            $payload = $pdfService->payload($report);
            $name = Str::slug($payload['student']->name).'-'.$payload['student']->admission_number.'.pdf';
            $zip->addFromString($name, Pdf::setPaper('a4')->loadView('reports.pdf', $payload)->output());
        }

        $zip->close();

        $batch->update(['status' => ReportBatch::STATUS_READY, 'file_path' => $path]);

        $batch->user->notify(new BulkReportsReady($batch));
    }

    public function failed(\Throwable $e): void
    {
        ReportBatch::whereKey($this->reportBatchId)->update(['status' => ReportBatch::STATUS_FAILED]);
    }
}
