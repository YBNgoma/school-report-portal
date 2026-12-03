@extends('layouts.app')

@section('title', 'Reports')

@section('content')
<p class="page-lead">Compile term reports from the entered marks, then approve and publish them.</p>

<form method="GET" action="{{ route('reports.index') }}" class="paper-card mb-8 grid gap-4 p-6 sm:grid-cols-3">
    <div class="sm:col-span-2">
        <label for="term" class="lbl">Term</label>
        <x:select name="term" id="term" :options="$terms->mapWithKeys(fn ($t) => [$t->id => $t->name.' ('.$t->academicYear?->name.')'])"
            :selected="$selectedTerm?->id" placeholder="Choose a term" />
    </div>
    <div class="flex items-end">
        <button type="submit" class="btn w-full">Load</button>
    </div>
</form>

@if ($selectedTerm)
    <div class="mb-6 flex flex-wrap gap-3">
        @can(\App\Support\Permissions::REPORTS_COMPILE)
            <form method="POST" action="{{ route('reports.compile') }}">
                @csrf
                <input type="hidden" name="term_id" value="{{ $selectedTerm->id }}">
                <button type="submit" class="btn btn-ghost">Compile reports for {{ $selectedTerm->name }}</button>
            </form>
        @endcan
        @can(\App\Support\Permissions::REPORTS_APPROVE)
            <form method="POST" action="{{ route('reports.approve-all') }}">
                @csrf
                <input type="hidden" name="term_id" value="{{ $selectedTerm->id }}">
                <button type="submit" class="btn btn-ghost">Approve all compiled</button>
            </form>
        @endcan
        @can(\App\Support\Permissions::REPORTS_PUBLISH)
            <form method="POST" action="{{ route('reports.publish-all') }}">
                @csrf
                <input type="hidden" name="term_id" value="{{ $selectedTerm->id }}">
                <button type="submit" class="btn btn-ghost">Publish all approved</button>
            </form>
        @endcan
    </div>

    <div class="paper-card mb-6 p-6">
        <p class="card-title">Download all reports for one class (ZIP)</p>
        <p class="mb-4 text-sm text-[#5a7085]">A ZIP with one PDF per student (cover, notice and one-page report), prepared in the background. You will see it appear under "Your PDFs" — usually within a minute.</p>
        <div class="flex flex-wrap gap-3">
            @forelse ($attendanceClasses as $class)
                <form class="inline-flex" method="POST" action="{{ route('reports.bulk.request') }}">
                    @csrf
                    <input type="hidden" name="term_id" value="{{ $selectedTerm->id }}">
                    <input type="hidden" name="school_class_id" value="{{ $class->id }}">
                    <button type="submit" class="btn btn-ghost">{{ $class->name }}</button>
                </form>
            @empty
                <p class="text-sm text-[#5a7085]">No classes to choose from yet.</p>
            @endforelse
        </div>
    </div>

    @if ($reportBatches->isNotEmpty())
        <div class="paper-card mb-6 p-6">
            <p class="card-title">Your PDFs</p>
            <table class="tbl">
                <thead><tr><th>Class</th><th>Status</th><th></th></tr></thead>
                <tbody>
                    @foreach ($reportBatches as $batch)
                        <tr>
                            <td>{{ $batch->schoolClass->name }}</td>
                            <td>
                                @if ($batch->status === \App\Models\ReportBatch::STATUS_READY)
                                    <span class="badge">Ready</span>
                                @elseif ($batch->status === \App\Models\ReportBatch::STATUS_FAILED)
                                    <span class="badge">Failed — please try again</span>
                                @else
                                    <span class="badge">Preparing…</span>
                                @endif
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @if ($batch->status === \App\Models\ReportBatch::STATUS_READY)
                                    <a href="{{ route('reports.bulk.download', $batch) }}" class="link">Download</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if ($errors->has('status'))
        <p class="err mb-4">{{ $errors->first('status') }}</p>
    @endif

    @foreach ($attendanceClasses as $class)
        <form method="POST" action="{{ route('reports.attendance') }}" class="paper-card mb-6 overflow-x-auto p-6">
            @csrf
            <input type="hidden" name="term_id" value="{{ $selectedTerm->id }}">
            <input type="hidden" name="school_class_id" value="{{ $class->id }}">

            <div class="mb-4 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="card-title">Attendance — {{ $class->name }}</p>
                    <label class="lbl" for="days_total_{{ $class->id }}">School days in term</label>
                    <input type="number" id="days_total_{{ $class->id }}" name="days_total" min="0" max="400" required
                        value="{{ $attendance->first()?->days_total }}" class="field w-28">
                </div>
                <button type="submit" class="btn">Save attendance</button>
            </div>

            <table class="tbl">
                <thead><tr><th>Student</th><th>Days present</th></tr></thead>
                <tbody>
                    @forelse ($class->students as $student)
                        <tr>
                            <td class="font-medium">{{ $student->name }}</td>
                            <td>
                                <input type="number" name="days_present[{{ $student->id }}]" min="0" max="400"
                                    value="{{ $attendance->get($student->id)?->days_present }}" class="field w-28">
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="2" class="py-4 text-[#5a7085]">No students in this class yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </form>
    @endforeach

    <div class="paper-card mb-6 p-6">
        <p class="card-title">Report remarks</p>
        <p class="page-lead mb-4">Class teachers write the class-teacher comment; staff with approval rights write the principal (head) comment. Both print on the PDF when enabled in Settings &rarr; Report template. Published reports are locked.</p>
        <div class="grid gap-4">
            @forelse ($reports as $report)
                <form method="POST" action="{{ route('reports.remarks', $report) }}" class="rounded-xl border border-[#dde3ee] p-4">
                    @csrf
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <p class="font-medium">{{ $report->student?->name }} <span class="text-[#5a7085]">· {{ $report->student?->schoolClass?->name ?? '—' }}</span></p>
                        <span class="badge">{{ $report->status }}</span>
                    </div>
                    <div class="grid gap-4 md:grid-cols-2">
                        @can(\App\Support\Permissions::MARKS_ENTER)
                            <div>
                                <label class="lbl" for="teacher_{{ $report->id }}">Class-teacher comment</label>
                                <textarea id="teacher_{{ $report->id }}" name="class_teacher_comment" rows="3" maxlength="1000"
                                    placeholder="e.g. Commendable effort all term…"
                                    @disabled($report->status === \App\Models\Report::PUBLISHED)
                                    class="field w-full">{{ old('class_teacher_comment', $report->class_teacher_comment) }}</textarea>
                            </div>
                        @endcan
                        @can(\App\Support\Permissions::REPORTS_APPROVE)
                            <div>
                                <label class="lbl" for="head_{{ $report->id }}">Principal (head) comment</label>
                                <textarea id="head_{{ $report->id }}" name="principal_comment" rows="3" maxlength="1000"
                                    placeholder="e.g. Very good progress…"
                                    @disabled($report->status === \App\Models\Report::PUBLISHED)
                                    class="field w-full">{{ old('principal_comment', $report->principal_comment) }}</textarea>
                            </div>
                        @endcan
                    </div>
                    @if ($report->status !== \App\Models\Report::PUBLISHED)
                        <div class="mt-3 flex justify-end">
                            <button type="submit" class="btn">Save remarks</button>
                        </div>
                    @else
                        <p class="mt-3 text-sm text-[#5a7085]">Locked — this report is published.</p>
                    @endif
                </form>
            @empty
                <p class="py-2 text-[#5a7085]">No reports yet — compile them for this term first.</p>
            @endforelse
        </div>
    </div>

    <div class="paper-card overflow-x-auto p-6">
        <table class="tbl">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Class</th>
                    <th>Average</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reports as $report)
                    <tr>
                        <td class="font-medium">{{ $report->student?->name }}</td>
                        <td class="text-[#5a7085]">{{ $report->student?->schoolClass?->name ?? '—' }}</td>
                        <td>{{ $report->average !== null ? number_format((float) $report->average, 2) : '—' }}</td>
                        <td><span class="badge">{{ $report->status }}</span></td>
                        <td class="whitespace-nowrap">
                            @if ($report->status === \App\Models\Report::COMPILED)
                                @can(\App\Support\Permissions::REPORTS_APPROVE)
                                    <form method="POST" action="{{ route('reports.approve', $report) }}" class="inline">
                                        @csrf
                                        <button class="link">Approve</button>
                                    </form>
                                @endcan
                            @elseif ($report->status === \App\Models\Report::APPROVED)
                                @can(\App\Support\Permissions::REPORTS_PUBLISH)
                                    <form method="POST" action="{{ route('reports.publish', $report) }}" class="inline">
                                        @csrf
                                        <button class="link">Publish</button>
                                    </form>
                                @endcan
                            @endif
                            @unless ($report->status === \App\Models\Report::DRAFT)
                                <a href="{{ route('reports.pdf', $report) }}" class="link ml-3">PDF</a>
                            @endunless
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-4 text-[#5a7085]">No reports yet — compile them for this term.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif
@endsection
