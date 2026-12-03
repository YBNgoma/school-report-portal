<?php

namespace App\Http\Controllers;

use App\Models\Assignment;
use App\Models\Mark;
use App\Models\SchoolClass;
use App\Models\Term;
use App\Support\Permissions;
use App\Support\Roles;
use Illuminate\Http\Request;

class MarkController extends Controller
{
    public function index(Request $request)
    {
        $assignment = $request->filled('assignment')
            ? $this->assignableTo($request, (int) $request->query('assignment'))
            : null;

        if ($request->filled('assignment')) {
            abort_unless($assignment, 404);
        }
        $term = $request->filled('term') ? Term::find($request->query('term')) : null;

        $students = $assignment
            ? $assignment->schoolClass->students()->orderBy('name')->get()
            : collect();

        $marks = ($assignment && $term)
            ? Mark::where('assignment_id', $assignment->id)
                ->where('term_id', $term->id)
                ->get()
                ->keyBy('student_id')
            : collect();

        return view('marks.index', [
            'terms' => Term::with('academicYear')->orderBy('id')->get(),
            'assignments' => $this->assignmentsFor($request)->with(['schoolClass.academicYear', 'subject'])->get(),
            'classes' => $request->user()->can(Permissions::IMPORT_EXPORT)
                ? SchoolClass::with('academicYear')->orderBy('name')->get()
                : collect(),
            'selectedTerm' => $term,
            'selectedAssignment' => $assignment,
            'students' => $students,
            'marks' => $marks,
            'canEnter' => $request->user()->can(Permissions::MARKS_ENTER),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'term_id' => ['required', 'exists:terms,id'],
            'assignment_id' => ['required', 'exists:assignments,id'],
            'scores' => ['present', 'array'],
            'scores.*' => ['nullable', 'numeric', 'between:0,100'],
            'comments' => ['sometimes', 'array'],
            'comments.*' => ['nullable', 'string', 'max:500'],
        ]);

        $assignment = $this->assignableTo($request, (int) $data['assignment_id']);
        abort_unless($assignment, 403);

        $enrolled = $assignment->schoolClass->students()->pluck('id')->all();

        foreach ($data['scores'] as $studentId => $score) {
            if (! in_array((int) $studentId, $enrolled, true)) {
                continue;
            }

            $comment = trim((string) ($data['comments'][$studentId] ?? ''));

            Mark::updateOrCreate(
                [
                    'student_id' => (int) $studentId,
                    'assignment_id' => $assignment->id,
                    'term_id' => $data['term_id'],
                ],
                [
                    'score' => $score === '' ? null : $score,
                    'teacher_comment' => $comment === '' ? null : $comment,
                ],
            );
        }

        return redirect()->route('marks.index', [
            'term' => $data['term_id'],
            'assignment' => $assignment->id,
        ])->with('status', __('Marks saved.'));
    }

    /**
     * Admins can enter marks for any assignment; teachers only for their own.
     */
    private function assignableTo(Request $request, int $assignmentId): ?Assignment
    {
        $query = Assignment::with('schoolClass')->whereKey($assignmentId);

        if (! $request->user()->hasRole(Roles::ADMIN)) {
            $query->where('teacher_id', $request->user()->id);
        }

        return $query->first();
    }

    private function assignmentsFor(Request $request)
    {
        $query = Assignment::query()->orderBy('id');

        if (! $request->user()->hasRole(Roles::ADMIN)) {
            $query->where('teacher_id', $request->user()->id);
        }

        return $query;
    }
}
