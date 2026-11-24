@extends('layouts.app')

@section('title', 'Report summary')

@section('content')
<div class="mx-auto max-w-2xl">
    <div class="paper-card p-6 sm:p-8">
        <div class="flex items-start justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-[#5a7085]">David Livingstone Memorial High School</p>
                <h1 class="font-display mt-1 text-2xl">{{ $student->name }}</h1>
                <p class="text-sm text-[#5a7085]">{{ $report->term->name }} ({{ $report->term->academicYear?->name }}) · {{ $student->schoolClass?->name ?? '—' }}</p>
            </div>
            <div class="print:hidden flex gap-3">
                <button type="button" onclick="window.print()" class="btn btn-ghost">Print</button>
                <a href="{{ route('portal.reports.pdf', $report) }}" class="btn">Download PDF</a>
            </div>
        </div>

        <dl class="mt-6 grid grid-cols-2 gap-4 text-center sm:grid-cols-4">
            <div class="rounded-xl border border-[#dde3ee] p-4">
                <dt class="text-xs uppercase tracking-wider text-[#5a7085]">Average</dt>
                <dd class="font-display mt-1 text-2xl">{{ $report->average !== null ? number_format((float) $report->average, 1).'%' : '—' }}</dd>
            </div>
            <div class="rounded-xl border border-[#dde3ee] p-4">
                <dt class="text-xs uppercase tracking-wider text-[#5a7085]">Band</dt>
                <dd class="font-display mt-1 text-2xl">{{ $band }}</dd>
            </div>
            <div class="rounded-xl border border-[#dde3ee] p-4">
                <dt class="text-xs uppercase tracking-wider text-[#5a7085]">Position</dt>
                <dd class="font-display mt-1 text-2xl">{{ $position !== null ? $position.' of '.$classSize : '—' }}</dd>
            </div>
            <div class="rounded-xl border border-[#dde3ee] p-4">
                <dt class="text-xs uppercase tracking-wider text-[#5a7085]">Attendance</dt>
                <dd class="font-display mt-1 text-2xl">{{ $attendancePct !== null ? $attendancePct.'%' : '—' }}</dd>
            </div>
        </dl>

        <p class="mt-4 text-sm text-[#5a7085]">
            @if ($attendance && $attendance->days_total)
                Present {{ $attendance->days_present }} of {{ $attendance->days_total }} school days.
            @else
                Attendance has not been recorded for this term yet.
            @endif
            Full subject marks and teacher comments are in the PDF report card.
        </p>

        <p class="mt-6 text-center print:hidden">
            <a href="{{ route('portal.index') }}" class="link">← Back to all reports</a>
        </p>
    </div>
</div>
@endsection
