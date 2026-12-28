<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $report->report_number }}</title>
<style>
    @page { margin: 70px 55px 70px 55px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #18181b; line-height: 1.5; }
    h1 { font-size: 20px; margin: 0 0 4px; }
    h2 { font-size: 13px; margin: 22px 0 6px; border-bottom: 1px solid #e4e4e7; padding-bottom: 3px; }
    .muted { color: #71717a; }
    table { width: 100%; border-collapse: collapse; }
    td, th { text-align: left; padding: 3px 6px 3px 0; vertical-align: top; }
    .stamp { color: #b45309; font-weight: bold; }
</style>
</head>
<body>
@php
    $labels = collect($sections);
    $cover = $sections['cover']['auto'];
@endphp

<h1>Assessment report</h1>
<p class="muted">{{ $cover['company'] }} · {{ $cover['date'] }}</p>
@if ($report->status !== 'final')
    <p class="stamp">{{ strtoupper(str_replace('_', ' ', $report->status)) }} (not final)</p>
@endif
<p>
    Overall score: <strong>{{ $cover['overall_score'] ?? 'not available' }}</strong>
    @if ($cover['band']) · {{ $cover['band'] }} @endif
</p>
@if ($cover['band_meaning']) <p class="muted">{{ $cover['band_meaning'] }}</p> @endif
@if ($cover['legal_review_firm']) <p>Legal review: {{ $cover['legal_review_firm'] }}</p> @endif

@foreach ($sections as $key => $s)
    @continue($key === 'cover')
    <h2>{{ $s['title'] }}</h2>
    @switch($key)
        @case('scope')
            <p>{{ $s['auto']['statement'] ?? '' }}</p>
            @if (!empty($s['auto']['jurisdictions'])) <p class="muted">Jurisdictions: {{ implode(', ', $s['auto']['jurisdictions']) }}</p> @endif
            @break
        @case('summary')
            <p>{!! nl2br(e($s['text']['body'] ?? '')) !!}</p>
            @break
        @case('dimensions')
            <table>@foreach ($s['auto'] as $d)<tr><td>{{ $d['dimension'] }}</td><td><strong>{{ $d['score'] }}</strong></td></tr>@endforeach</table>
            @break
        @case('legal')
        @case('commercial')
            @forelse ($s['auto'] as $r)
                <p><strong>{{ $r['matter'] }}</strong>@if ($r['market']) ({{ $r['market'] }})@endif: {{ $r['rating_label'] }} <span class="muted">{{ $r['source'] }}</span><br>
                @if (!empty($r['finding'])) {{ $r['finding'] }} @endif
                @if (!empty($r['evidence'])) <br><span class="muted">Evidence: {{ $r['evidence'] }}</span> @endif
                @if ($key === 'commercial' && !empty($s['text']['observations'][$r['matter']] ?? null)) <br>{{ $s['text']['observations'][$r['matter']] }} @endif</p>
            @empty
                <p class="muted">Nothing to report.</p>
            @endforelse
            @break
        @case('open_matters')
            <ol>@forelse ($s['auto'] as $r)<li>{{ $r['matter'] }}: {{ $r['rating_label'] }}</li>@empty<li class="muted">None.</li>@endforelse</ol>
            @break
        @case('action_plan')
            <ol>@forelse (($s['text']['items'] ?? []) as $i)<li>{{ $i }}</li>@empty<li class="muted">No actions.</li>@endforelse</ol>
            @break
        @case('verified_profile')
            <p>{{ $s['auto']['eligible'] ? 'Eligible.' : 'Not eligible yet. ' . implode(' ', $s['auto']['reasons']) }}</p>
            @break
        @case('appendix')
            <ul>@forelse ($s['auto'] as $d)<li>{{ $d['name'] }}</li>@empty<li class="muted">No documents.</li>@endforelse</ul>
            @break
        @default
            <p>{{ $s['auto']['statement'] ?? '' }}</p>
    @endswitch
@endforeach

<script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->getFont('DejaVu Sans');
        $text = "{{ $report->report_number }} · {{ str_replace('_', ' ', $report->status) }} · v{{ $report->version }} · page {PAGE_NUM} of {PAGE_COUNT}  |  " . {!! var_export((string) $cover['footer'], true) !!};
        $pdf->page_text(55, $pdf->get_height() - 40, $text, $font, 8, [0.44, 0.44, 0.48]);
    }
</script>
</body>
</html>
