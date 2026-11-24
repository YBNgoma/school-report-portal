@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="display text-2xl">Hello, {{ auth()->user()->name }}</h1>
        <p class="page-lead mb-0">
            <span class="uppercase tracking-wider text-xs">Roles:</span>
            <span class="font-semibold">{{ auth()->user()->roles->pluck('name')->join(', ') ?: 'none' }}</span>
        </p>
    </div>

    @if (! empty($progress))
        <section class="paper-card p-6">
            <div class="mb-4 flex flex-wrap items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5a7085]">Term progress</p>
                    <h2 class="font-display text-xl">{{ $progress['term']->name }} ({{ $progress['term']->academicYear?->name }})</h2>
                </div>
                <a href="{{ $progress['reportsUrl'] }}" class="link">Open reports</a>
            </div>

            <div class="grid gap-4 text-center sm:grid-cols-4">
                <div class="rounded-xl border border-[#dde3ee] p-4">
                    <p class="font-display text-2xl">{{ $progress['published'] }}/{{ $progress['total'] }}</p>
                    <p class="text-[#4b6478]">Published</p>
                </div>
                <div class="rounded-xl border border-[#dde3ee] p-4">
                    <p class="font-display text-2xl">{{ $progress['compiled'] + $progress['approved'] }}</p>
                    <p class="text-[#4b6478]">In review</p>
                </div>
                <div class="rounded-xl border border-[#dde3ee] p-4">
                    <p class="font-display text-2xl">{{ $progress['average'] !== null ? $progress['average'].'%' : '—' }}</p>
                    <p class="text-[#4b6478]">Term average</p>
                </div>
                <div class="rounded-xl border border-[#dde3ee] p-4">
                    <p class="font-display text-2xl">{{ $progress['missingMarksCount'] }}</p>
                    <p class="text-[#4b6478]">No marks yet</p>
                </div>
            </div>

            <div class="mt-4 h-3 overflow-hidden rounded-full bg-[#e3e9f7]" role="progressbar"
                aria-valuenow="{{ $progress['publishedPct'] }}" aria-valuemin="0" aria-valuemax="100">
                <div class="h-full rounded-full bg-[#1e3a8a]" style="width: {{ $progress['publishedPct'] }}%"></div>
            </div>
            <p class="mt-1 text-sm text-[#5a7085]">{{ $progress['publishedPct'] }}% published</p>

            @if ($progress['missingMarksLine'] || $progress['missingTeacherRemarks'] > 0 || $progress['missingHeadRemarks'] > 0)
                <ul class="mt-4 space-y-1 text-sm text-[#4b6478]">
                    @if ($progress['missingMarksLine'])
                        <li>{{ $progress['missingMarksLine'] }}</li>
                    @endif
                    @if ($progress['missingTeacherRemarks'] > 0)
                        <li>{{ $progress['missingTeacherRemarks'] }} compiled report(s) still need a class-teacher comment.</li>
                    @endif
                    @if ($progress['missingHeadRemarks'] > 0)
                        <li>{{ $progress['missingHeadRemarks'] }} approved report(s) still need a principal comment.</li>
                    @endif
                </ul>
            @else
                <p class="mt-4 text-sm text-[#4b6478]">Nothing blocking — every student has marks and every report in review has its comments.</p>
            @endif
        </section>
    @endif

    @if (count($cards) > 0)
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($cards as $card)
                <a href="{{ $card['href'] }}" class="paper-card card-link p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-[#5a7085]">{{ $card['label'] }}</p>
                    <p class="display mt-2 text-3xl">{{ $card['value'] }}</p>
                </a>
            @endforeach
        </div>
    @else
        <div class="paper-card p-4 text-sm text-[#4b6478]">
            Your account has no modules assigned yet. Ask an administrator to check your role.
        </div>
    @endif
</div>
@endsection
