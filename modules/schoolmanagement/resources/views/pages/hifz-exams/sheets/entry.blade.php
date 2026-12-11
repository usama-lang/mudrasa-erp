@extends('schoolmanagement::layouts.print-page')

@section('page_margin', '8mm 10mm')
@section('title', bi('Teacher Entry Sheet') . ' — ' . $exam->name)
@section('page_size', 'A4 portrait')

@section('styles')
    @include('schoolmanagement::pages.hifz-exams.sheets.partials.list-styles')
@endsection

@section('content')
    @forelse ($classes as $students)
        <section class="page">
            <div class="head">
                <img src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
                {{ bi('Teacher Entry Sheet') }} — {{ $exam->name }}
                <small>{{ bi('Class') }}: {{ $students->first()['class'] }} · {{ bi('Students') }}: {{ $students->count() }}</small>
            </div>
            <table>
                <thead>
                    <tr>
                        <th class="num">#</th>
                        <th>{{ bi('Name') }}</th>
                        <th>{{ bi('Father Name') }}</th>
                        <th class="num">{{ bi('Paras') }}</th>
                        @foreach ($teacherSubjects as $subject)
                            <th class="num">{{ $subject['name'] }} ({{ $subject['total'] }})</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($students->values() as $i => $student)
                        <tr>
                            <td class="num">{{ $i + 1 }}</td>
                            <td>{{ $student['name'] }}</td>
                            <td>{{ $student['father'] }}</td>
                            <td class="num">{{ $student['paras'] }}</td>
                            @foreach ($teacherSubjects as $subject)
                                <td></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="sign">
                <span>{{ bi('Class Teacher') }}</span>
                <span>{{ bi('Exam Supervisor') }}</span>
            </div>
        </section>
    @empty
        <p class="empty">{{ bi('No records found.') }}</p>
    @endforelse
@endsection
