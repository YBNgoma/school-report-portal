<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Teacher-editable comments that appear on the report card PDF:
 * per-subject (marks), class-teacher and principal (reports).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->text('class_teacher_comment')->nullable()->after('average');
            $table->text('principal_comment')->nullable()->after('class_teacher_comment');
        });

        Schema::table('marks', function (Blueprint $table) {
            $table->string('teacher_comment', 500)->nullable()->after('score');
        });

        // Switch on the new PDF sections for existing installs.
        $row = DB::table('report_templates')->where('id', 1)->first();

        if ($row) {
            $sections = json_decode($row->sections ?? '[]', true) ?: [];
            $add = ['summary', 'subject_comments', 'class_teacher_remarks', 'principal_remarks'];

            foreach ($add as $key) {
                if (! in_array($key, $sections, true)) {
                    $sections[] = $key;
                }
            }

            DB::table('report_templates')->where('id', 1)->update([
                'sections' => json_encode(array_values($sections)),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('marks', function (Blueprint $table) {
            $table->dropColumn('teacher_comment');
        });

        Schema::table('reports', function (Blueprint $table) {
            $table->dropColumn(['class_teacher_comment', 'principal_comment']);
        });
    }
};
