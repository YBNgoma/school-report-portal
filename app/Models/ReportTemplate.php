<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * The single report card layout used for every PDF.
 */
class ReportTemplate extends Model
{
    /** Section keys that can be shown on a report card, in print order. */
    public const SECTIONS = [
        'student_details' => 'Student details',
        'summary' => 'Overall score strip (average, band, strongest subject, attendance)',
        'attendance' => 'Attendance',
        'academic_performance' => 'Academic performance',
        'subject_comments' => 'Subject comments (teacher remarks per subject)',
        'class_teacher_remarks' => "Class teacher's remarks",
        'principal_remarks' => "Principal's remarks (head comments)",
        'grade_scale' => 'Grading key (mark bands)',
        'prepared_by' => 'Prepared by (class teacher signature line)',
    ];

    protected $fillable = ['sections'];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
        ];
    }

    public static function current(): self
    {
        // NOTE: never look up by id here — id is guarded, so
        // firstOrCreate(['id' => 1]) silently inserted a duplicate row per call.
        return self::query()->first() ?? self::create([
            'sections' => array_keys(self::SECTIONS),
        ]);
    }

    public function shows(string $section): bool
    {
        return in_array($section, $this->sections ?? [], true);
    }
}
