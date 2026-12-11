@extends('schoolmanagement::layouts.print')

@php
    $title = [
        'list' => bi('Result List'),
        'classes' => bi('Class-wise Result'),
        'summary' => bi('Madrasa Summary'),
        'top_class' => bi('Class-wise: top 3'),
        'top_category' => bi('Category-wise: top 3'),
    ][$report];
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $totals = collect($structure['subjects']);
    $averageSubjects = $totals->where('in_average', true);
    $letterhead = \Modules\SchoolManagement\Services\HifzExamSetupService::letterhead($exam->campus?->name ?? $rows->first()['campus'] ?? null);
@endphp

@section('title', $title . ' — ' . $exam->name)
@section('orientation', 'landscape')
@section('sheet_class', 'landscape')

@section('content')
    <style>
        .head { display: none; }
        .banner { display: block; height: 14mm; max-width: 100%; margin: 0 auto 2mm; }
        .report ol { list-style: none; margin: 0; padding: 0; }
        .report td { vertical-align: top; font-size: 11px; }
        .report li span, .report li bdi { margin-inline-end: 3px; }
        h2 { font-size: 15px; margin: 12px 0 4px; line-height: 2; }
        tr { break-inside: avoid; }
        .cards { display: grid; grid-template-columns: repeat(6, 1fr); gap: 8px; margin-bottom: 10px; }
        .cards div { border: 1px solid var(--line); border-radius: 6px; text-align: center; }
        .cards strong { display: block; font-size: 18px; line-height: 1.6; }
        .average td { background: var(--soft); font-weight: 700; }
    </style>

    <img class="banner" src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
    <div class="doc-title">{{ $title }} — {{ $exam->name }} @if ($exam->session) <bdi>{{ $exam->session }}</bdi> @endif · <bdi>{{ $exam->exam_date->format('d-m-Y') }}</bdi></div>

    @if ($report === 'list')
        <table>
            <thead>
                <tr>
                    <th class="num">#</th>
                    <th class="num">{{ bi('Admission No.') }}</th>
                    <th>{{ bi('Name') }}</th>
                    <th>{{ bi('Class') }}</th>
                    <th class="num">{{ bi('Paras') }}</th>
                    @foreach ($totals as $subject)
                        <th class="num">{{ $subject['name'] }} ({{ $subject['total'] }})</th>
                    @endforeach
                    <th class="num">{{ bi('Total') }} ({{ $totals->sum('total') }})</th>
                    <th class="num">%</th>
                    <th class="num">{{ bi('Grade') }}</th>
                    <th class="num">{{ bi('Class position') }}</th>
                    <th class="num">{{ bi('Category position') }}</th>
                    <th class="num">{{ bi('Overall position') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr>
                        <td class="num">{{ $loop->iteration }}</td>
                        <td class="num"><bdi>{{ $row['admission_no'] }}</bdi></td>
                        <td>{{ $row['name'] }}</td>
                        <td><bdi>{{ $row['class'] }}</bdi></td>
                        <td class="num">{{ $row['paras'] === null ? '—' : $fmt($row['paras']) }}</td>
                        @foreach ($totals as $subject)
                            @php $cell = $row['subjects'][$subject['id']]; @endphp
                            <td class="num">{{ $cell['obtained'] === null ? '—' : $fmt($cell['obtained']) }}</td>
                        @endforeach
                        @if ($row['complete'])
                            <td class="num"><strong>{{ $fmt($row['obtained']) }}</strong></td>
                            <td class="num">{{ $fmt($row['percentage']) }}</td>
                            <td class="num {{ $row['passed'] ? '' : 'badge-fail' }}"><bdi dir="ltr">{{ $row['grade'] }}</bdi></td>
                        @else
                            <td class="num" colspan="3">{{ $row['is_absent'] ? bi('Absent') : bi('Not entered') }}</td>
                        @endif
                        <td class="num">{{ $row['class_position'] ?? '—' }}</td>
                        <td class="num">{{ $row['category_position'] ?? '—' }}</td>
                        <td class="num">{{ $row['overall_position'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="30" class="num">{{ bi('No records found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($report === 'classes')
        {{-- Only the subjects of the overall average, with one average line per class. --}}
        @foreach ($groups['class'] as $group)
            <h2>{{ bi('Class') }}: <bdi>{{ $group['label'] }}</bdi></h2>
            <table>
                <thead>
                    <tr>
                        <th class="num">#</th>
                        <th>{{ bi('Student') }}</th>
                        <th class="num">{{ bi('Paras') }}</th>
                        @foreach ($averageSubjects as $subject)
                            <th class="num">{{ $subject['name'] }} ({{ $subject['total'] }})</th>
                        @endforeach
                        <th class="num">{{ bi('Total') }} ({{ $averageSubjects->sum('total') }})</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows->where('class_id', $group['id'])->values() as $row)
                        @php $obtained = $averageSubjects->map(fn ($s) => $row['subjects'][$s['id']]['obtained']); @endphp
                        <tr>
                            <td class="num">{{ $loop->iteration }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td class="num">{{ $row['paras'] === null ? '—' : $fmt($row['paras']) }}</td>
                            @foreach ($obtained as $value)
                                <td class="num">{{ $value === null ? '—' : $fmt($value) }}</td>
                            @endforeach
                            <td class="num"><strong>{{ $obtained->contains(null) ? '—' : $fmt($obtained->sum()) }}</strong></td>
                        </tr>
                    @endforeach
                    <tr class="average">
                        <td colspan="3">{{ bi('Average marks') }}</td>
                        @foreach ($averageSubjects as $subject)
                            <td class="num">{{ $fmt($group['averages'][$subject['id']]) }}%</td>
                        @endforeach
                        <td class="num">{{ $fmt($group['overall_average']) }}%</td>
                    </tr>
                </tbody>
            </table>
        @endforeach
    @elseif ($report === 'summary')
        <div class="cards">
            @foreach ([[bi('Students'), $summary['students']], [bi('Appeared'), $summary['appeared']], [bi('Passed'), $summary['passed']], [bi('Failed'), $summary['failed']], [bi('Pass %'), $fmt($summary['pass_percentage']) . '%'], [bi('Overall average'), $fmt($summary['overall_average']) . '%']] as [$label, $value])
                <div>{{ $label }}<strong><bdi>{{ $value }}</bdi></strong></div>
            @endforeach
        </div>
        <h2>{{ bi('Class-wise') }}</h2>
        @include('schoolmanagement::pages.hifz-exams.partials.summary-table', ['groups' => $groups['class'], 'groupLabel' => bi('Class')])
        <h2>{{ bi('Category-wise') }}</h2>
        @include('schoolmanagement::pages.hifz-exams.partials.summary-table', ['groups' => $groups['category'], 'groupLabel' => bi('Category')])
    @else
        @php $by = $report === 'top_class' ? 'class' : 'category'; @endphp
        @include('schoolmanagement::pages.hifz-exams.partials.top-three', ['groups' => $groups[$by], 'groupLabel' => $by === 'class' ? bi('Class') : bi('Category')])
    @endif

    <div class="sign">
        <span>{{ bi('Exam Supervisor') }}</span>
        <span>{{ bi('Principal Signature') }}</span>
    </div>
@endsection
