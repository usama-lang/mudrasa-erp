@extends('schoolmanagement::layouts.print')

@section('title', bi('Question Paper') . ' — ' . $exam->name)
@section('campus', $exam->campus?->name ?? '')

@section('content')
    <style>
        .paper + .paper { break-before: page; margin-top: 24px; }
        .paper .blank { flex: 1; border-bottom: 1px dotted var(--ink); min-height: 1.6em; }
        .paper h2 { display: flex; justify-content: space-between; font-size: 15px; margin: 14px 0 4px; line-height: 1.9; }
        .paper h2 span { font-size: 12px; font-weight: 400; }
        .paper .q { width: 70px; white-space: nowrap; }
        .paper .m { width: 70px; }
        .paper .text { white-space: pre-line; font-size: 15px; line-height: 2.1; height: 58px; }
        .paper tr { break-inside: avoid; }
        @media print { .paper + .paper { margin-top: 0; } }
    </style>

    @forelse ($sheets as $sheet)
        @php
            $student = $sheet['student'];
            $paper = $sheet['paper'];
        @endphp
        <section class="paper">
            @unless ($loop->first)
                <header class="head">
                    <div>
                        <h1>{{ config('app.name') }}</h1>
                        @if ($exam->campus)
                            <div class="sub">{{ $exam->campus->name }}</div>
                        @endif
                    </div>
                    <div class="sub ltr">{{ now()->format('d-m-Y') }}</div>
                </header>
            @endunless

            <div class="doc-title">{{ bi('Question Paper') }} — {{ $exam->name }}</div>
            <div class="meta">
                <div><b>{{ bi('Category') }}:</b> <span class="ltr">{{ $paper['category'] }}</span></div>
                <div><b>{{ bi('Total Marks') }}:</b> {{ $paper['total'] }}</div>
                <div><b>{{ bi('Name') }}:</b> <span class="{{ $student ? '' : 'blank' }}">{{ $student['name'] ?? '' }}</span></div>
                <div><b>{{ bi('Father Name') }}:</b> <span class="{{ $student ? '' : 'blank' }}">{{ $student['father'] ?? '' }}</span></div>
                <div><b>{{ bi('Class') }}:</b> <span class="{{ $student ? '' : 'blank' }}">{{ $student['class'] ?? '' }}</span></div>
                <div><b>{{ bi('Paras') }}:</b> <span class="{{ $student ? '' : 'blank' }}">{{ $student['paras'] ?? '' }}</span></div>
                <div><b>{{ bi('Date') }}:</b> <span class="ltr">{{ $exam->exam_date->format('d-m-Y') }}</span></div>
                @if ($exam->session)
                    <div><b>{{ bi('Session') }}:</b> <span class="ltr">{{ $exam->session }}</span></div>
                @endif
            </div>

            @foreach ($paper['subjects'] as $subject)
                <h2>{{ $subject['name'] }} <span>{{ bi('Total Marks') }}: {{ $subject['total'] }}</span></h2>
                <table>
                    <thead>
                        <tr>
                            <th class="num q">{{ bi('Question') }}</th>
                            <th></th>
                            <th class="num m">{{ bi('Total Marks') }}</th>
                            <th class="num m">{{ bi('Obtained') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($subject['questions'] as $question)
                            <tr>
                                <td class="num">{{ $loop->iteration }}</td>
                                <td class="text">{{ $question['text'] }}</td>
                                <td class="num">{{ $question['marks'] }}</td>
                                <td></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endforeach

            <table style="margin-top: 14px;">
                <tr class="totals">
                    <td>{{ bi('Total') }}</td>
                    <td class="num m">{{ $paper['total'] }}</td>
                    <td class="m"></td>
                </tr>
            </table>

            <div class="sign">
                <span>{{ bi('Examiner Signature') }}</span>
                <span>{{ bi('Exam Supervisor') }}</span>
            </div>
        </section>
    @empty
        <p style="text-align: center;">{{ bi('No records found.') }}</p>
    @endforelse
@endsection
