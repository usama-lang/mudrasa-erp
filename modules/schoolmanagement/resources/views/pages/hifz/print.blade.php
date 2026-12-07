@extends('schoolmanagement::layouts.print')

@section('title', bi('Hifz Progress'))
@section('campus', $student->campus?->name ?? '')

@section('content')
    <div class="doc-title">{{ bi('Hifz Progress') }}</div>
    <div class="meta">
        <div><b>{{ bi('Name') }}:</b> {{ $student->student_name }}</div>
        <div><b>{{ bi('Father Name') }}:</b> {{ $student->father_name }}</div>
        <div><b>{{ bi('Class') }}:</b> {{ $student->schoolClass?->name }}</div>
        <div><b>{{ bi('Admission No.') }}:</b> <span class="ltr">{{ $student->admission_no }}</span></div>
        <div><b>{{ bi('Paras') }}:</b> {{ $student->para_quantity ?? '-' }}</div>
        <div>
            <b>{{ bi('Quality') }}:</b>
            @foreach ($summary as $quality => $count)
                {{ $qualities[$quality] }} {{ $count }}@if (! $loop->last)، @endif
            @endforeach
        </div>
    </div>

    @include('schoolmanagement::pages.hifz.partials.history-table', ['records' => $records])

    <div class="sign">
        <span>{{ bi('Teacher Signature') }}</span>
        <span>{{ bi('Principal Signature') }}</span>
    </div>
@endsection
