@extends('layouts.app')

@section('title', 'Parent portal')

@section('content')
<p class="page-lead">Only published reports appear here — one section per child, newest term last, with the change since the previous term.</p>

@if (! $guardian)
    <p class="paper-card p-6 text-sm text-[#5a7085]">Your account is not linked to a guardian record yet. Ask the school to link it.</p>
@elseif ($grouped->isEmpty())
    <p class="paper-card p-6 text-sm text-[#5a7085]">No published reports yet.</p>
@else
    @foreach ($grouped as $studentReports)
        @php $child = $studentReports->first()->student; @endphp
        <section class="paper-card mb-6 overflow-x-auto p-6">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-display text-xl">{{ $child->name }}</h2>
                    <p class="text-sm text-[#5a7085]">{{ $child->schoolClass?->name ?? '—' }} · {{ $child->admission_number }}</p>
                </div>
            </div>

            <table class="tbl">
                <thead>
                    <tr>
                        <th>Term</th>
                        <th>Average</th>
                        <th>Trend</th>
                        <th>Attendance</th>
                        <th>Report</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($studentReports as $report)
                        @php
                            $att = $attendances->get($report->student_id.'_'.$report->term_id);
                            $trend = $trends[$report->id] ?? null;
                        @endphp
                        <tr>
                            <td class="font-medium">{{ $report->term->name }} ({{ $report->term->academicYear?->name }})</td>
                            <td>{{ $report->average !== null ? number_format((float) $report->average, 2) : '—' }}</td>
                            <td>
                                @if ($trend === null)
                                    <span class="text-[#5a7085]">—</span>
                                @elseif ($trend > 0)
                                    <span class="font-semibold text-green-700">▲ +{{ $trend }}</span>
                                @elseif ($trend < 0)
                                    <span class="font-semibold text-[#d62b2b]">▼ {{ $trend }}</span>
                                @else
                                    <span class="text-[#5a7085]">= 0</span>
                                @endif
                            </td>
                            <td>
                                @if ($att && $att->days_total)
                                    {{ $att->days_present }}/{{ $att->days_total }}
                                    ({{ (int) round($att->days_present / $att->days_total * 100) }}%)
                                @else
                                    <span class="text-[#5a7085]">—</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('portal.reports.show', $report) }}" class="link">View</a>
                                <a href="{{ route('portal.reports.pdf', $report) }}" class="link ml-3">Download PDF</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endforeach
@endif
@endsection
