<?php

namespace Tests\Feature;

use App\Jobs\GenerateClassReportsPdf;
use App\Models\AcademicYear;
use App\Models\Assignment;
use App\Models\Mark;
use App\Models\Report;
use App\Models\ReportBatch;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Subject;
use App\Models\Term;
use App\Models\User;
use App\Notifications\BulkReportsReady;
use App\Services\ReportPdfService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * The queued "download all reports for one class" PDF:
 * request -> queue -> ready file + notification -> download.
 */
class BulkReportPdfTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teacher;

    private Term $term;

    private SchoolClass $class;

    private Student $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create()->assignRole('admin');
        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->teacher->givePermissionTo(\App\Support\Permissions::REPORTS_COMPILE);

        $year = AcademicYear::factory()->create(['name' => '2025/2026']);
        $this->term = Term::factory()->forYear($year, 'Term 1')->create();
        $this->class = SchoolClass::factory()->forYear($year, 'Grade 7A')
            ->taughtBy($this->teacher->id)
            ->create();

        $this->student = Student::factory()->create(['school_class_id' => $this->class->id]);

        $assignment = Assignment::factory()
            ->forClass($this->class)
            ->forSubject(Subject::factory()->create())
            ->taughtBy($this->teacher->id)
            ->create();

        Mark::create([
            'student_id' => $this->student->id,
            'assignment_id' => $assignment->id,
            'term_id' => $this->term->id,
            'score' => 80,
        ]);

        $this->actingAs($this->teacher)->post('/reports/compile', ['term_id' => $this->term->id]);
    }

    public function test_the_job_zips_one_pdf_per_student_and_notifies(): void
    {
        $batch = ReportBatch::create([
            'user_id' => $this->admin->id,
            'term_id' => $this->term->id,
            'school_class_id' => $this->class->id,
            'status' => ReportBatch::STATUS_QUEUED,
        ]);

        (new GenerateClassReportsPdf($batch->id, $this->term->id, $this->class->id))
            ->handle(app(ReportPdfService::class));

        $batch->refresh();

        $this->assertSame(ReportBatch::STATUS_READY, $batch->status);
        $this->assertNotNull($batch->file_path);
        $this->assertTrue(Storage::disk('local')->exists($batch->file_path));
        $this->assertStringEndsWith('.zip', $batch->file_path);

        $zip = new \ZipArchive;
        $zip->open(Storage::disk('local')->path($batch->file_path));
        $this->assertSame(1, $zip->numFiles);
        $this->assertStringContainsString('%PDF', $zip->getFromIndex(0));
        $zip->close();

        $this->assertSame(1, $this->admin->unreadNotifications()->count());
        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->admin->id,
            'type' => BulkReportsReady::class,
        ]);
    }

    public function test_the_job_marks_a_batch_failed_when_no_reports_exist(): void
    {
        $batch = ReportBatch::create([
            'user_id' => $this->admin->id,
            'term_id' => $this->term->id,
            'school_class_id' => $this->class->id,
            'status' => ReportBatch::STATUS_QUEUED,
        ]);

        Report::where('student_id', $this->student->id)->update(['status' => Report::DRAFT]);

        (new GenerateClassReportsPdf($batch->id, $this->term->id, $this->class->id))
            ->handle(app(ReportPdfService::class));

        $batch->refresh();
        $this->assertSame(ReportBatch::STATUS_FAILED, $batch->status);
    }

    public function test_requesting_a_bulk_pdf_creates_a_batch_and_dispatches_the_job(): void
    {
        Queue::fake();

        $this->actingAs($this->teacher)->post('/reports/bulk-pdf', [
            'term_id' => $this->term->id,
            'school_class_id' => $this->class->id,
        ])->assertRedirect();

        Queue::assertPushed(GenerateClassReportsPdf::class);
        $this->assertDatabaseHas('report_batches', [
            'user_id' => $this->teacher->id,
            'status' => ReportBatch::STATUS_QUEUED,
        ]);
    }

    public function test_class_teachers_cannot_request_other_classes_reports(): void
    {
        $otherYear = AcademicYear::factory()->create(['name' => '2099/2100']);
        $otherClass = SchoolClass::factory()->forYear($otherYear, 'Grade 9B')->create();

        $this->actingAs($this->teacher)->post('/reports/bulk-pdf', [
            'term_id' => $this->term->id,
            'school_class_id' => $otherClass->id,
        ])->assertForbidden();
    }

    public function test_only_the_requester_or_an_admin_can_download(): void
    {
        $batch = ReportBatch::create([
            'user_id' => $this->teacher->id,
            'term_id' => $this->term->id,
            'school_class_id' => $this->class->id,
            'status' => ReportBatch::STATUS_READY,
            'file_path' => 'report-batches/test.pdf',
        ]);

        Storage::disk('local')->put($batch->file_path, '%PDF-test');

        $this->actingAs($this->teacher)->get('/reports/bulk/'.$batch->id)->assertOk();
        $this->actingAs($this->admin)->get('/reports/bulk/'.$batch->id)->assertOk();

        $stranger = User::factory()->create()->assignRole('teacher');
        $this->actingAs($stranger)->get('/reports/bulk/'.$batch->id)->assertForbidden();
    }
}
