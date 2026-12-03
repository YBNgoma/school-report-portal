@extends('layouts.app')

@section('title', 'Marks import preview')

@section('content')
<p class="page-lead">Check what will be saved for {{ $class?->name }} — {{ $term?->name }} ({{ $term?->academicYear?->name }}). Nothing is written until you save.</p>

<div class="mx-auto max-w-6xl space-y-6">
    <div class="paper-card p-6">
        <h2 class="card-title">Import summary</h2>
        <p>
            <span class="font-medium">{{ count($rows) }}</span> students will be saved
            ({{ collect($rows)->whereNull('student_id')->count() }} new),
            <span class="font-medium">{{ count($problems) }}</span> rows will be rejected.
        </p>
        @if (collect($subjects)->whereNull('subject_id')->isNotEmpty())
            <p class="mt-2 text-sm text-[#5a7085]">New subjects to be created: {{ collect($subjects)->whereNull('subject_id')->pluck('name')->implode(', ') }}</p>
        @endif

        <div class="mt-6 flex flex-wrap items-center gap-4">
            <form method="POST" action="{{ route('marks.import.commit', request()->route('token')) }}">
                @csrf
                <button type="submit" class="btn" @disabled(empty($rows))>Save marks for {{ count($rows) }} students</button>
            </form>
            <a href="{{ route('marks.index') }}" class="link">Cancel</a>
        </div>
    </div>

    @if (! empty($problems))
        <div class="paper-card p-6">
            <h2 class="card-title">Problems to fix in the file</h2>
            <ul class="space-y-3 text-sm">
                @foreach ($problems as $line => $messages)
                    <li>
                        <span class="font-medium">Row {{ $line }}</span>
                        <ul class="text-[#5a7085]">
                            @foreach ($messages as $message)<li>{{ $message }}</li>@endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! empty($rows))
        <div class="paper-card overflow-x-auto p-6">
            <h2 class="card-title">Marks to be saved</h2>
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Row</th>
                        <th>Student</th>
                        @foreach ($subjects as $subject)<th>{{ $subject['name'] }}</th>@endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $line => $row)
                        <tr>
                            <td class="text-[#5a7085]">{{ $line }}</td>
                            <td class="font-medium">{{ $row['name'] }} @unless ($row['student_id'])<span class="text-[#5a7085]">(new)</span>@endunless</td>
                            @foreach ($subjects as $col => $subject)<td>{{ $row['marks'][$col] ?? '—' }}</td>@endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
