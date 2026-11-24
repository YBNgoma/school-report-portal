<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Report — {{ $student->name }}</title>
    <style>
        @page { margin: 28px 36px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #16213a; }
        table { width: 100%; border-collapse: collapse; }
        .brand-bar { background: #14286b; color: #ffffff; border-radius: 10px; }
        .brand-bar td { vertical-align: middle; padding: 12px 16px; }
        .school { font-size: 17px; font-weight: bold; letter-spacing: .6px; }
        .motto { font-size: 9px; color: #d7def2; font-style: italic; margin-top: 3px; }
        .term-pill { background: #d62b2b; color: #ffffff; font-size: 10px; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; padding: 7px 14px; border-radius: 20px; text-align: center; }
        .title { text-align: center; font-size: 13px; font-weight: bold; margin: 14px 0 4px; text-transform: uppercase; letter-spacing: .6px; }
        .subtitle { text-align: center; font-size: 9px; color: #5a7085; margin-bottom: 10px; }
        .info td { vertical-align: top; padding: 8px 10px; }
        .info { background: #eef1f7; border-radius: 8px; }
        .label { font-size: 8px; color: #5a7085; text-transform: uppercase; letter-spacing: .6px; }
        .value { font-size: 12px; font-weight: bold; margin-top: 2px; }
        .stat td { text-align: center; padding: 10px 6px; vertical-align: top; }
        .stat { margin-top: 10px; }
        .stat-box { background: #ffffff; border: 1px solid #dde3ee; border-radius: 8px; padding: 8px 4px; }
        .stat-num { font-size: 20px; font-weight: bold; color: #14286b; }
        .stat-cap { font-size: 8px; color: #5a7085; text-transform: uppercase; letter-spacing: .5px; margin-top: 3px; }
        .section { font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: .6px; color: #14286b; margin: 16px 0 6px; border-bottom: 2px solid #d62b2b; padding-bottom: 4px; }
        .marks th { text-align: left; font-size: 8px; color: #ffffff; text-transform: uppercase; letter-spacing: .5px; padding: 7px 8px; background: #14286b; }
        .marks td { padding: 7px 8px; border-bottom: 1px solid #e7ebf3; vertical-align: middle; }
        .subject { font-size: 11px; font-weight: bold; }
        .teacher { font-size: 8px; color: #5a7085; text-transform: uppercase; }
        .score { font-weight: bold; font-size: 13px; color: #14286b; }
        .bar-outer { width: 110px; background: #e5e9f2; border-radius: 6px; height: 9px; }
        .bar-inner { height: 9px; border-radius: 6px; }
        .band { display: inline-block; font-size: 8px; font-weight: bold; text-transform: uppercase; padding: 2px 8px; border-radius: 10px; }
        .remarks td { vertical-align: top; padding: 0 10px 0 0; }
        .remark-box { border: 1px solid #c9a227; border-radius: 8px; padding: 10px 12px; }
        .remark-title { font-size: 9px; font-weight: bold; text-transform: uppercase; color: #14286b; letter-spacing: .5px; }
        .remark-body { font-size: 10px; margin-top: 6px; line-height: 1.55; }
        .sign { font-size: 10px; font-style: italic; margin-top: 8px; color: #14286b; }
        .footer { text-align: center; font-size: 8.5px; color: #5a7085; margin-top: 18px; border-top: 1px solid #dde3ee; padding-top: 8px; }
    </style>
</head>
<body>
@php
    $logoPath = public_path('images/school-logo.png');
    $logo = null;
    if (is_file($logoPath)) {
        $logo = 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath));
    }
    $scored = $subjects->filter(fn ($s) => $s['score'] !== null);
    $avg = $report->average ?? ($scored->count() ? round($scored->avg('score'), 2) : null);
    $best = $scored->sortByDesc('score')->first();
    $weakest = $scored->sortBy('score')->first();
    $attPct = ($attendance && $attendance->days_total) ? round($attendance->days_present / $attendance->days_total * 100) : null;
    $band = fn ($v) => $v === null ? '—' : ($v >= 85 ? 'Outstanding' : ($v >= 75 ? 'Very Good' : ($v >= 60 ? 'Good' : 'Needs Improvement')));
    $barColor = fn ($v) => $v === null ? '#c3cad9' : ($v >= 85 ? '#1e7e34' : ($v >= 75 ? '#14286b' : ($v >= 60 ? '#c9a227' : '#d62b2b')));
    $overallRemark = $avg === null
        ? 'No marks have been recorded for this term yet.'
        : ($avg >= 85 ? 'Exceptional term. Keep setting the standard.'
        : ($avg >= 75 ? 'Commendable effort and understanding throughout. This learner is close to outstanding — keep pushing.'
        : ($avg >= 60 ? 'Satisfactory progress with room to grow. Focused revision will lift the next term.'
        : 'The learner needs structured support and consistent practice to improve next term.')));
@endphp

    <table class="brand-bar">
        <tr>
            <td style="width: 64px">
                @if ($logo)
                    <img src="{{ $logo }}" style="width: 52px; height: 52px;">
                @endif
            </td>
            <td>
                <div class="school">DAVID LIVINGSTONE MEMORIAL HIGH SCHOOL</div>
                <div class="motto">School Report Portal &mdash; Knowledge, Character, Service</div>
            </td>
            <td style="width: 190px">
                <div class="term-pill">{{ $term->name }} &middot; {{ $year->name }}</div>
            </td>
        </tr>
    </table>

    <div class="title">Progress Report</div>
    <div class="subtitle">Official term report card &middot; generated {{ $date }}</div>

    @if ($sections->contains('student_details'))
    <table class="info">
        <tr>
            <td style="width: 32%">
                <div class="label">Student name</div>
                <div class="value">{{ $student->name }}</div>
                <div class="label" style="margin-top: 4px;">Admission &middot; {{ $student->admission_number }}</div>
            </td>
            <td style="width: 20%">
                <div class="label">Class</div>
                <div class="value">{{ $class?->name ?? '—' }}</div>
            </td>
            <td style="width: 24%">
                <div class="label">Date</div>
                <div class="value">{{ $date }}</div>
            </td>
            @if ($sections->contains('prepared_by'))
            <td style="width: 24%">
                <div class="label">Prepared by</div>
                <div class="value">{{ $preparedBy ?? '—' }}</div>
            </td>
            @endif
        </tr>
    </table>
    @endif

    @if ($sections->contains('summary'))
    <table class="stat">
        <tr>
            <td style="width: 20%">
                <div class="stat-box">
                    <div class="stat-num">{{ $avg !== null ? number_format($avg, 1).'%' : '—' }}</div>
                    <div class="stat-cap">Term average</div>
                </div>
            </td>
            <td style="width: 20%">
                <div class="stat-box">
                    <div class="stat-num" style="font-size: 13px; padding-top: 4px;">{{ $band($avg) }}</div>
                    <div class="stat-cap">Overall band</div>
                </div>
            </td>
            <td style="width: 20%">
                <div class="stat-box">
                    <div class="stat-num">{{ isset($position) && $position !== null ? $position.' of '.$classSize : '—' }}</div>
                    <div class="stat-cap">Position in class</div>
                </div>
            </td>
            <td style="width: 20%">
                <div class="stat-box">
                    <div class="stat-num" style="font-size: 12px; padding-top: 5px;">{{ $best ? $best['name'].' '.number_format($best['score'], 0).'%' : '—' }}</div>
                    <div class="stat-cap">Strongest subject</div>
                </div>
            </td>
            <td style="width: 20%">
                <div class="stat-box">
                    <div class="stat-num">{{ $attPct !== null ? $attPct.'%' : '—' }}</div>
                    <div class="stat-cap">Attendance</div>
                </div>
            </td>
        </tr>
    </table>
    @endif

    @if ($sections->contains('attendance'))
    <table style="margin-top: 8px;">
        <tr>
            <td style="width: 50%">
                <div class="label">Days present</div>
                <div class="value">{{ $attendance?->days_present ?? '—' }}</div>
            </td>
            <td style="width: 50%">
                <div class="label">Days in term</div>
                <div class="value">{{ $attendance?->days_total ?? '—' }}</div>
            </td>
        </tr>
    </table>
    @endif

    @if ($sections->contains('academic_performance'))
    <div class="section">Academic performance</div>

    @php $showSubjectComments = $sections->contains('subject_comments'); @endphp
    <table class="marks">
        <thead>
            <tr>
                <th style="width: {{ $showSubjectComments ? '34%' : '44%' }}">Subject</th>
                <th style="width: {{ $showSubjectComments ? '16%' : '18%' }}">Mark</th>
                <th style="width: {{ $showSubjectComments ? '28%' : '38%' }}">Progress</th>
                @if ($showSubjectComments)
                <th style="width: 22%">Comment</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($subjects as $subject)
                <tr>
                    <td>
                        <div class="subject">{{ $subject['name'] }}</div>
                        <div class="teacher">{{ strtoupper($subject['code']) }}@if ($subject['teacher']) &middot; {{ $subject['teacher'] }}@endif</div>
                    </td>
                    <td class="score">{{ $subject['score'] !== null ? number_format((float) $subject['score'], 0).'%' : '—' }}</td>
                    <td>
                        <div class="bar-outer">
                            <div class="bar-inner" style="width: {{ $subject['score'] !== null ? max(4, min(100, (float) $subject['score'])).'%' : '4%' }}; background: {{ $barColor($subject['score']) }};"></div>
                        </div>
                    </td>
                    @if ($showSubjectComments)
                    <td><span class="band" style="background: #eef1f7; color: #14286b;">{{ $subject['comment'] ?? '—' }}</span></td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $showSubjectComments ? '4' : '3' }}">No subjects are assigned to this class.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
    @endif

    @if ($sections->contains('grade_scale'))
    <div class="section">Grading key</div>
    <table class="marks">
        <thead>
            <tr>
                <th style="width: 50%">Band</th>
                <th style="width: 50%">Mark range</th>
            </tr>
        </thead>
        <tbody>
            <tr><td><span class="band" style="background: #eef1f7; color: #14286b;">Outstanding</span></td><td class="score">85 – 100%</td></tr>
            <tr><td><span class="band" style="background: #eef1f7; color: #14286b;">Very Good</span></td><td class="score">75 – 84%</td></tr>
            <tr><td><span class="band" style="background: #eef1f7; color: #14286b;">Good</span></td><td class="score">60 – 74%</td></tr>
            <tr><td><span class="band" style="background: #eef1f7; color: #14286b;">Needs Improvement</span></td><td class="score">0 – 59%</td></tr>
        </tbody>
    </table>
    @endif

    @if ($sections->contains('class_teacher_remarks') || $sections->contains('principal_remarks'))
    <div class="section">Remarks</div>
    <table class="remarks">
        <tr>
            @if ($sections->contains('class_teacher_remarks'))
            <td style="width: {{ $sections->contains('principal_remarks') ? '50%' : '100%' }}">
                <div class="remark-box">
                    <div class="remark-title">Class teacher&rsquo;s remarks</div>
                    <div class="remark-body">{{ $report->class_teacher_comment ?? $overallRemark }}</div>
                    @if ($sections->contains('prepared_by'))
                    <div class="sign">{{ $preparedBy ?? 'Class Teacher' }}</div>
                    @endif
                </div>
            </td>
            @endif
            @if ($sections->contains('principal_remarks'))
            <td style="width: {{ $sections->contains('class_teacher_remarks') ? '50%' : '100%' }}">
                <div class="remark-box">
                    <div class="remark-title">Principal&rsquo;s remarks</div>
                    <div class="remark-body">{{ $report->principal_comment ?? ($avg !== null && $avg >= 75 ? 'Very good progress. This learner is well placed to achieve even more next term.' : ($avg !== null && $avg >= 60 ? 'Steady work this term. Consistency in every subject will bring the next breakthrough.' : 'Every learner can improve — we invite parents to partner with us for targeted support next term.')) }}</div>
                    <div class="sign">The Principal</div>
                </div>
            </td>
            @endif
        </tr>
    </table>
    @endif

    <div class="footer">
        David Livingstone Memorial High School &middot; School Report Portal &mdash; Term progress report<br>
        {{ $class?->name ?? 'Class' }} &middot; {{ $term->name }} {{ $year->name }} &middot; {{ $date }}
    </div>
</body>
</html>
