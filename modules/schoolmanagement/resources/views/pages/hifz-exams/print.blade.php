@extends('schoolmanagement::layouts.print')

@php
    $title = match ($report) {
        'class' => bi('Class-wise: top 3'),
        'category' => bi('Category-wise: top 3'),
        default => bi('Result List'),
    };
    $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
    $printed = $report ? collect() : $rows->filter(fn ($r) => $r['complete'] || $r['is_absent'] || $r['obtained'] > 0);
@endphp

@section('title', $title . ' — ' . $exam->name)
@section('campus', $exam->campus?->name ?? '')
@section('orientation', 'landscape')
@section('sheet_class', 'landscape')

@section('content')
    <style>
        .report ol { list-style: none; margin: 0; padding: 0; }
        .report td { vertical-align: top; font-size: 11px; }
        .report li span, .report li bdi { margin-inline-end: 3px; }
        tr { break-inside: avoid; }
    </style>

    <div class="doc-title">{{ $title }} — {{ $exam->name }}</div>
    <div class="meta">
        <div><b>{{ bi('Date') }}:</b> <span class="ltr">{{ $exam->exam_date->format('d-m-Y') }}</span></div>
        @if ($exam->session)
            <div><b>{{ bi('Session') }}:</b> <span class="ltr">{{ $exam->session }}</span></div>
        @endif
        <div><b>{{ bi('Result complete') }}:</b> <span class="ltr">{{ $rows->where('complete', true)->count() }} / {{ $rows->count() }}</span></div>
    </div>

    @if ($report)
        @include('schoolmanagement::pages.hifz-exams.partials.report-table', [
            'groups' => $reports[$report],
            'groupLabel' => $report === 'class' ? bi('Class') : bi('Category'),
        ])
    @else
        <table>
            <thead>
                <tr>
                    <th class="num">{{ bi('Position') }}</th>
                    <th>{{ bi('Name') }}</th>
                    <th>{{ bi('Father Name') }}</th>
                    <th>{{ bi('Class') }}</th>
                    <th class="num">{{ bi('Paras') }}</th>
                    <th class="num">{{ bi('Category') }}</th>
                    @foreach ($structure['subjects'] as $subject)
                        <th class="num">{{ $subject['name'] }} ({{ $subject['total'] }})</th>
                    @endforeach
                    <th class="num">{{ bi('Total') }} ({{ array_sum(array_column($structure['subjects'], 'total')) }})</th>
                    <th class="num">%</th>
                    <th class="num">{{ bi('Grade') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($printed as $row)
                    <tr>
                        <td class="num">{{ $row['position'] ?? '—' }}</td>
                        <td>{{ $row['name'] }}</td>
                        <td>{{ $row['father'] }}</td>
                        <td>{{ $row['class'] }}</td>
                        <td class="num">{{ $row['paras'] === null ? '—' : $fmt($row['paras']) }}</td>
                        <td class="num"><span class="ltr">{{ $row['category'] ?? '—' }}</span></td>
                        @foreach ($structure['subjects'] as $subject)
                            @php $cell = $row['subjects'][$subject['id']]; @endphp
                            <td class="num">{{ $cell['obtained'] === null ? '—' : $fmt($cell['obtained']) }}</td>
                        @endforeach
                        <td class="num"><strong>{{ $fmt($row['obtained']) }}</strong></td>
                        <td class="num">{{ $fmt($row['percentage']) }}</td>
                        <td class="num">{{ $row['is_absent'] ? bi('Absent') : ($row['grade'] ?? bi('Incomplete')) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="30" class="num">{{ bi('No records found.') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <div class="sign">
        <span>{{ bi('Exam Supervisor') }}</span>
        <span>{{ bi('Principal Signature') }}</span>
    </div>
@endsection
