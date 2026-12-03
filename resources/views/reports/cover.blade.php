@php
    $logoPath = public_path('images/school-logo.png');
    $logo = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath)) : null;
@endphp
<div class="cover">
    <div class="c-name">David Livingstone</div>
    <div class="c-school">Memorial Secondary School</div>
    <div class="c-church">Uniting Presbyterian Church<br>in Southern Africa</div>
    <div class="c-pill">School Report</div>
    <div>@if ($logo)<img class="c-logo" src="{{ $logo }}" alt="">@endif</div>
    <div class="c-motto">NECTAMEN CONSUMEBATUR</div>
    <div class="c-student">{{ $term->name }} &middot; {{ $year->name }}<b>{{ $student->name }}</b>{{ $class?->name }}</div>
    <div class="c-addr">David Livingstone Secondary School<br>P. Bag Q5290<br>Bulawayo<br>Tel: 0784 966 044</div>
    <div class="c-slogan">We can do it.</div>
    <div class="c-level">O&rsquo;LEVEL</div>
    <div class="c-verse">Proverbs 19 v 2: It is not good for a man to be without knowledge</div>
</div>
<div style="page-break-after: always"></div>
<div class="notice">
    <h2>REPORT NOTICE</h2>
    <p>This report is issued without erasure or alterations and is valid without school stamp.</p>
    <p>It <b>MUST</b> be returned to school at the beginning of every term with Parent/Guardians Signature.</p>
    <p>In the event of loss or damage, a <b>FEE</b> will be charged.</p>
    <p>All fees owing and/or due <b>MUST</b> be paid on or before schools open otherwise this report will not be issued.</p>
    <p>This report remains the property of the school until the pupil leaves this school.</p>
    <p>The report indicates the Course Mark, Exam Mark and Symbol/Grade.</p>
    <table class="grades">
        <tr>
            <td style="width: 50%; vertical-align: top">
                <h3>ZJC</h3>
                <table>
                    @foreach ([[1,'75-100%'],[2,'70-74%'],[3,'65-69%'],[4,'60-64%'],[5,'55-59%'],[6,'50-54%'],[7,'45-49%'],[8,'40-44%'],[9,'0-39%']] as [$g, $r])
                        <tr><td style="width: 30px">{{ $g }}</td><td>{{ $r }}</td></tr>
                    @endforeach
                </table>
            </td>
            <td style="width: 50%; vertical-align: top">
                <h3>ORDINARY LEVEL</h3>
                <table>
                    @foreach ([['A','70-100%'],['B','60-69%'],['C','50-59%'],['D','45-49%'],['E','40-44%'],['U','0-39%']] as [$g, $r])
                        <tr><td style="width: 30px">{{ $g }}</td><td>{{ $r }}</td></tr>
                    @endforeach
                </table>
            </td>
        </tr>
    </table>
    <div class="verse">Have all spiritual blessing in Christ (Eph. 1 vs 3)</div>
</div>
<div style="page-break-after: always"></div>
