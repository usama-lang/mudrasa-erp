@extends('schoolmanagement::layouts.print-page')

@section('title', bi('Result Card') . ' — ' . $exam->name)

@section('toolbar_note')
    <div>{{ bi('Print on both sides, flip on the short edge, and turn on background graphics.') }}</div>
@endsection

@section('styles')
<style>
    :root { --navy: #1a365d; --gold: #c9a84c; --dark-gold: #b8860b; --ink: #1a202c; --muted: #4a5568; --line: #d1d5db; }
    .sheet { width: 297mm; height: 210mm; margin: 12px auto; background: #fff; break-after: page; overflow: hidden; display: grid; grid-template: 1fr 1fr / 1fr 1fr; }
    .card { position: relative; overflow: hidden; display: flex; flex-direction: column; padding: 4mm 5mm; border: 1px dashed var(--line); line-height: 1.9; color: var(--ink); min-width: 0; min-height: 0; }
    .card::before { content: ""; position: absolute; inset: 2mm; border: 1px solid rgba(201, 168, 76, .3); border-radius: 4px; pointer-events: none; }
    .card.empty { align-items: center; justify-content: center; background: #fafafa; color: #ccc; font-size: 14px; }
    .ornament { display: flex; justify-content: center; gap: 4px; margin-bottom: 2mm; }
    .ornament span { width: 20px; height: 2px; border-radius: 2px; background: var(--gold); }
    .ornament span:nth-child(even) { width: 35px; }
    .banner { display: block; width: 350px; max-width: 100%; margin: 0 auto; }
    .title { text-align: center; margin: 1mm 0; color: var(--navy); font-size: 15px; font-weight: 700; }
    .title small { display: block; font-size: 9px; font-weight: 500; color: var(--muted); line-height: 1.7; }
    .names { flex-shrink: 0; border: 1px solid var(--line); border-radius: 6px; overflow: hidden; margin-bottom: 1.5mm; }
    .names div { display: flex; justify-content: space-between; align-items: center; padding: 0 6px; background: #fafbfc; }
    .names div + div { border-top: 1px solid var(--line); }
    .names span { font-size: 9px; color: var(--muted); }
    .names strong { font-size: 12px; color: #0f1a2e; line-height: 2.5; }
    .photo { flex: 1; min-height: 0; width: 100%; max-height: 46mm; object-fit: cover; border-radius: 6px; border: 1px solid var(--line); }
    .foot { margin-top: auto; border-top: 1px solid var(--line); text-align: center; font-size: 8px; color: var(--muted); line-height: 2.2; }
    .foot b { color: var(--dark-gold); }
    .bar { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--navy); margin-bottom: 1mm; line-height: 1.8; }
    .bar strong { font-size: 13px; color: var(--navy); }
    .bar span { font-size: 9px; color: var(--muted); }
    .result { width: 100%; border-collapse: collapse; font-size: 10px; line-height: 1.75; }
    .result th { background: var(--navy); color: #fff; border: 1px solid var(--navy); font-weight: 600; }
    .result td { border: 1px solid var(--line); text-align: center; font-variant-numeric: tabular-nums; }
    .result td:first-child, .result th:first-child { text-align: start; padding-inline-start: 6px; font-weight: 600; }
    .result tbody tr:nth-child(even) { background: #fafbfc; }
    .result tfoot td { background: #f0f4f8; color: var(--navy); border-color: var(--navy); font-weight: 700; }
    .boxes { display: grid; grid-template-columns: repeat(3, 1fr); gap: 1.5mm; margin: 1.5mm 0; }
    .box { border: 1px solid var(--line); border-radius: 6px; background: #f8fafc; text-align: center; line-height: 1.6; }
    .box span { display: block; font-size: 8px; color: var(--muted); }
    .box strong { font-size: 13px; color: var(--navy); }
    .box.gold { border-color: var(--gold); background: #fefcf5; }
    .box.gold strong { color: var(--dark-gold); }
    .remarks { font-size: 9px; color: var(--muted); }
    .remarks div { border-bottom: 1px dashed #6b7280; height: 4mm; }
    .sign { display: flex; justify-content: space-around; font-size: 9px; font-weight: 600; color: var(--dark-gold); margin-top: 1mm; }
    @media print { .sheet { margin: 0; } }
</style>
@endsection

@section('content')
    @php
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        $max = array_sum(array_column($structure['subjects'], 'total'));
        $missing = bi('Not entered');
        $letterheads = [];
        $letterhead = function ($campus) use (&$letterheads) {
            return $letterheads[$campus] ??= \Modules\SchoolManagement\Services\HifzExamSetupService::letterhead($campus);
        };
    @endphp

    @forelse ($rows->chunk(4) as $chunk)
        @php
            $front = $chunk->values()->pad(4, null);
            // Seen from behind, left and right change places: each result lands behind its own cover.
            $back = collect([1, 0, 3, 2])->map(fn ($i) => $front[$i]);
        @endphp

        <section class="sheet">
            @foreach ($front as $row)
                @if ($row === null)
                    <div class="card empty">— {{ bi('Empty') }} —</div>
                    @continue
                @endif
                <div class="card">
                    <div class="ornament"><span></span><span></span><span></span><span></span><span></span></div>
                    <img class="banner" src="{{ asset($letterhead($row['campus'])['banner']) }}" alt="{{ config('receipt.title_text') }}">
                    <div class="title">{{ bi('Result Card') }}<small>{{ $exam->name }} · <bdi>{{ $exam->session ?: $exam->exam_date->format('Y') }}</bdi></small></div>
                    <div class="names">
                        <div><span>{{ bi('Student name') }}</span><strong>{{ $row['name'] }}</strong></div>
                        <div><span>{{ bi('Father Name') }}</span><strong>{{ $row['father'] ?: '—' }}</strong></div>
                    </div>
                    <img class="photo" src="{{ asset(config('schoolmanagement.hifz_exam.photo')) }}" alt="">
                    <div class="foot"><b>✦</b> {{ config('receipt.title_text') }} • {{ $letterhead($row['campus'])['address'] }} <b>✦</b></div>
                </div>
            @endforeach
        </section>

        <section class="sheet">
            @foreach ($back as $row)
                @if ($row === null)
                    <div class="card empty">— {{ bi('Empty') }} —</div>
                    @continue
                @endif
                <div class="card">
                    <div class="bar">
                        <strong>{{ $row['name'] }}</strong>
                        <span>{{ bi('Class') }}: <bdi>{{ $row['class'] }}</bdi> &nbsp; {{ bi('Admission No.') }}: <bdi>{{ $row['admission_no'] }}</bdi> &nbsp; {{ bi('Paras') }}: {{ $row['paras'] === null ? '—' : $fmt($row['paras']) }}</span>
                    </div>
                    <table class="result">
                        <thead><tr><th>{{ bi('Subject') }}</th><th>{{ bi('Full marks') }}</th><th>{{ bi('Obtained') }}</th><th>{{ bi('Percent') }}</th></tr></thead>
                        <tbody>
                            @foreach ($structure['subjects'] as $subject)
                                @php $cell = $row['subjects'][$subject['id']]; @endphp
                                <tr>
                                    <td>{{ $subject['name'] }}</td>
                                    <td>{{ $subject['total'] }}</td>
                                    <td>{{ $cell['obtained'] === null ? '—' : $fmt($cell['obtained']) }}</td>
                                    <td>{{ $cell['percentage'] === null ? '—' : round($cell['percentage']) . '%' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr>
                                <td>{{ bi('Total') }}</td>
                                <td>{{ $max }}</td>
                                <td>{{ $row['complete'] ? $fmt($row['obtained']) : '—' }}</td>
                                <td>{{ $row['complete'] ? $fmt($row['percentage']) . '%' : '—' }}</td>
                            </tr>
                        </tfoot>
                    </table>
                    <div class="boxes">
                        <div class="box gold"><span>{{ bi('Percent') }}</span><strong>{{ $row['complete'] ? $fmt($row['percentage']) . '%' : ($row['is_absent'] ? bi('Absent') : $missing) }}</strong></div>
                        <div class="box"><span>{{ bi('Position') }}</span><strong>{{ $row['category_position'] ?? '—' }}</strong></div>
                        <div class="box"><span>{{ bi('Grade') }}</span><strong><bdi dir="ltr">{{ $row['grade'] ?? '—' }}</bdi></strong></div>
                    </div>
                    <div class="remarks">{{ bi('Teachers\' remarks') }}<div></div></div>
                    <div class="sign"><span>{{ bi('Principal (Mohtamim)') }}</span><span>{{ bi('Guardian') }}</span></div>
                    <div class="foot"><b>✦</b> {{ config('receipt.title_text') }} • {{ $letterhead($row['campus'])['address'] }} <b>✦</b></div>
                </div>
            @endforeach
        </section>
    @empty
        <p class="empty">{{ bi('No student here has marks yet.') }}</p>
    @endforelse
@endsection
