@extends('schoolmanagement::layouts.print-page')

@section('title', bi('Exam Sheet') . ' — ' . $exam->name)

@section('toolbar_note')
    @if ($withoutParas && ! $blank)
        <div>{{ bi('Students left out because their paras are not written:') }} {{ $withoutParas }}</div>
    @endif
@endsection

@section('styles')
<style>
    .page { width: 297mm; height: 210mm; margin: 12px auto; padding: 4mm 7mm; background: #fff; overflow: hidden; break-after: page; display: flex; flex-direction: column; position: relative; }
    .page::before { content: ""; position: absolute; inset: 0; background: url('{{ asset(config('schoolmanagement.hifz_exam.logo')) }}') center / 75mm no-repeat; opacity: .08; }
    .page > * { position: relative; }
    .head { text-align: center; border-bottom: 2px solid #000; padding-bottom: 1mm; margin-bottom: 2mm; font-size: 12px; line-height: 2; }
    .head img { height: 12mm; display: block; margin: 0 auto; max-width: 100%; }
    .tag { display: inline-block; border: 1px solid #000; border-radius: 10px; padding: 0 10px; margin-inline-start: 8px; }
    .blocks { flex: 1; display: grid; grid-template-rows: repeat(var(--per-page), 1fr); gap: 1.5mm; min-height: 0; }
    .block { border: 1px solid #000; border-radius: 6px; padding: 1mm 1.5mm; display: flex; flex-direction: column; min-height: 0; overflow: hidden; }
    table { width: 100%; border-collapse: collapse; }
    .who { border-bottom: 1px solid #000; margin-bottom: 1mm; font-size: 11px; line-height: 1.9; }
    .who th { font-weight: 600; white-space: nowrap; width: 1%; padding: 0 4px; }
    .who td { padding: 0 4px; white-space: nowrap; overflow: hidden; }
    .who .hl { background: #fff3b0; font-weight: 700; font-size: 13px; width: 24%; }
    .marks { flex: 1; font-size: 10px; line-height: 1.8; table-layout: fixed; }
    .marks th, .marks td { border: 1px solid #000; text-align: center; padding: 0 2px; overflow-wrap: anywhere; }
    .marks th { background: #f0f0f0; }
    .marks .row-name { width: 20mm; }
    .marks .small { width: 17mm; }
    .marks .detail { font-size: 9px; line-height: 1.9; }
    .marks .detail.text { font-size: 10px; font-weight: 600; white-space: pre-line; }
    .foot { display: flex; justify-content: space-between; border-top: 1px dashed #000; margin-top: 1mm; font-size: 10px; line-height: 2; }
    .intro { align-items: center; justify-content: center; text-align: center; }
    .intro .head { width: 100%; }
    .intro h1 { font-size: 22px; border: 2px solid #000; border-radius: 8px; padding: 0 24px; margin: 6mm 0; line-height: 2.2; }
    .intro table { width: auto; font-size: 15px; line-height: 2; }
    .intro th, .intro td { border: 1px solid #000; padding: 1mm 8mm; }
    .intro th { background: #f0f0f0; text-align: start; }
    .intro td { font-weight: 700; min-width: 50mm; }
    .ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; }
    @media print { .page { margin: 0; } }
</style>
@endsection

@section('content')
    @forelse ($papers as $paper)
        @php
            // Long question text needs taller blocks, so fewer students fit on a page.
            $longest = collect($paper['subjects'])->flatMap(fn ($s) => array_column($s['questions'], 'text'))->max(fn ($t) => mb_strlen($t)) ?? 0;
            $perPage = $longest > 130 ? 2 : ($longest > 60 ? 3 : 4);
            $pages = $paper['students']->values()->chunk($perPage);
        @endphp

        @unless ($blank)
            <section class="page intro">
                <div class="head">
                    <img src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
                    {{ bi('Exam Sheet') }} — {{ $exam->name }}
                </div>
                <h1>{{ bi('Category') }}: {{ bi('Para') }} <span class="ltr">{{ $paper['category'] }}</span></h1>
                <table>
                    <tr><th>{{ bi('Students') }}</th><td>{{ $paper['students']->count() }}</td></tr>
                    <tr><th>{{ bi('Pages') }}</th><td>{{ $pages->count() }}</td></tr>
                    @foreach ($paper['subjects'] as $subject)
                        @if (count($subject['questions']) > 1)
                            <tr><th>{{ bi('Questions') }} ({{ $subject['name'] }})</th><td>{{ count($subject['questions']) }}</td></tr>
                            <tr><th>{{ bi('Marks per question') }}</th><td>{{ implode('، ', array_column($subject['questions'], 'marks')) }}</td></tr>
                        @endif
                        <tr><th>{{ $subject['name'] }}</th><td>{{ $subject['total'] }}</td></tr>
                    @endforeach
                    <tr><th>{{ bi('Total Marks') }}</th><td>{{ $paper['total'] }}</td></tr>
                    <tr><th>{{ bi('Exam Date') }}</th><td><span class="ltr">{{ $exam->exam_date->format('d-m-Y') }}</span></td></tr>
                </table>
            </section>
        @endunless

        @foreach ($pages as $page)
            <section class="page">
                <div class="head">
                    <img src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
                    {{ bi('Exam Sheet') }} — {{ $exam->name }}
                    <span class="tag">{{ bi('Category') }}: {{ bi('Para') }} <span class="ltr">{{ $paper['category'] }}</span></span>
                </div>
                <div class="blocks" style="--per-page: {{ $perPage }}">
                    @foreach ($page as $index => $student)
                        <article class="block">
                            <table class="who">
                                <tr>
                                    <th>{{ $index + 1 }}۔ {{ bi('Name') }}</th><td class="hl">{{ $student['name'] ?? '' }}</td>
                                    <th>{{ bi('Father Name') }}</th><td class="hl">{{ $student['father'] ?? '' }}</td>
                                    <th>{{ bi('Class') }}</th><td>{{ $student['class'] ?? '__________' }}</td>
                                    <th>{{ bi('Admission No.') }}</th><td><span class="ltr">{{ $student['admission_no'] ?? '________' }}</span></td>
                                    <th>{{ bi('Paras') }}</th><td>{{ $student['paras'] ?? '______' }}</td>
                                </tr>
                            </table>
                            <table class="marks">
                                <thead>
                                    <tr>
                                        <th class="row-name">{{ bi('Detail') }}</th>
                                        @foreach ($paper['subjects'] as $subject)
                                            @if (count($subject['questions']) > 1)
                                                @foreach ($subject['questions'] as $i => $question)
                                                    <th>{{ bi('Question') }} {{ $i + 1 }} ({{ $question['marks'] }})</th>
                                                @endforeach
                                            @endif
                                            <th class="{{ count($subject['questions']) === 1 && $subject['questions'][0]['text'] !== '' ? '' : 'small' }}">{{ $subject['name'] }} ({{ $subject['total'] }})</th>
                                        @endforeach
                                        <th class="small">{{ bi('Total') }} ({{ $paper['total'] }})</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>{{ bi('Marks') }}</td>
                                        @foreach ($paper['subjects'] as $subject)
                                            @for ($i = count($subject['questions']) > 1 ? 0 : count($subject['questions']); $i <= count($subject['questions']); $i++)
                                                <td></td>
                                            @endfor
                                        @endforeach
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td>{{ bi('Question detail') }}</td>
                                        @foreach ($paper['subjects'] as $subject)
                                            @if (count($subject['questions']) > 1)
                                                @foreach ($subject['questions'] as $question)
                                                    @if ($question['text'] !== '')
                                                        <td class="detail text">{{ $question['text'] }}</td>
                                                    @else
                                                        <td class="detail">{{ bi('Para') }}: ____ {{ bi('Surah') }}: ______ {{ bi('Ayah') }}: ____</td>
                                                    @endif
                                                @endforeach
                                                <td></td>
                                            @else
                                                <td class="detail text">{{ $subject['questions'][0]['text'] }}</td>
                                            @endif
                                        @endforeach
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                            <div class="foot">
                                <span>{{ bi('Examiner remarks') }}: ______________________________________________________________</span>
                                <span>{{ bi('Examiner Signature') }}: ______________________</span>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
    @empty
        <p class="empty">{{ bi('No student here has paras written yet. Write the paras on the marks screen first, or print a blank sheet.') }}</p>
    @endforelse
@endsection
