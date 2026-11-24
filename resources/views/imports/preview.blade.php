@extends('layouts.app')

@section('title', 'Import preview')

@section('content')
<p class="page-lead">Check what will be saved before anything is written.</p>

<div class="mx-auto max-w-4xl space-y-6">
    <div class="paper-card p-6">
        <h2 class="card-title">Import summary</h2>
        <p>
            <span class="font-medium">{{ count($rows) }}</span>
            {{ trans_choice(':count row will be saved|:count rows will be saved', count($rows)) }}
            and
            <span class="font-medium">{{ count($problems) }}</span>
            {{ trans_choice(':count row will be rejected|:count rows will be rejected', count($problems)) }}.
        </p>

        <div class="mt-6 flex flex-wrap items-center gap-4">
            <form method="POST" action="{{ route('people.import.commit', request()->route('token')) }}">
                @csrf
                <button type="submit" class="btn" @disabled(empty($rows))>
                    Save {{ count($rows) }} {{ Str::plural('row', count($rows)) }}
                </button>
            </form>
            <a href="{{ route($list) }}" class="link">Cancel</a>
        </div>
    </div>

    @if (! empty($problems))
        <div class="paper-card p-6">
            <h2 class="card-title">Problems to fix in the file</h2>
            <ul class="space-y-3 text-sm">
                @foreach ($problems as $line => $messages)
                    <li>
                        <span class="font-medium">{{ $line }}</span>
                        <ul class="text-[#5a7085]">
                            @foreach ($messages as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (! empty($rows))
        <div class="paper-card overflow-x-auto p-6">
            <h2 class="card-title">Rows to be saved</h2>
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Row</th>
                        @foreach ($headers as $header)
                            <th>{{ str_replace('_', ' ', ucfirst($header)) }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $line => $row)
                        <tr>
                            <td class="text-[#5a7085]">{{ $line }}</td>
                            @foreach ($headers as $header)
                                <td>{{ $row[$header] ?? '—' }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
