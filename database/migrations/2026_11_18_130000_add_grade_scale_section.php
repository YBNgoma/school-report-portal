<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Switch on the new grading-key PDF section for existing installs.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('report_templates')->select('id', 'sections')->get() as $row) {
            $sections = json_decode($row->sections ?? '[]', true) ?: [];

            if (! in_array('grade_scale', $sections, true)) {
                $sections[] = 'grade_scale';

                DB::table('report_templates')->where('id', $row->id)->update([
                    'sections' => json_encode(array_values($sections)),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('report_templates')->select('id', 'sections')->get() as $row) {
            $sections = array_values(array_filter(
                json_decode($row->sections ?? '[]', true) ?: [],
                fn ($s) => $s !== 'grade_scale'
            ));

            DB::table('report_templates')->where('id', $row->id)->update([
                'sections' => json_encode($sections),
                'updated_at' => now(),
            ]);
        }
    }
};
