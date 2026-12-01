@extends('schoolmanagement::layouts.print')

@section('title', bi('Attendance Report'))
@section('orientation', 'landscape')
@section('sheet_class', 'landscape')

@section('content')
    <div class="doc-title">{{ bi('Attendance Report') }}</div>
    <div class="meta">
        <div><b>{{ bi('Attendance for') }}:</b> {{ $type === 'teacher' ? bi('Teachers') : bi('Students') }}</div>
        <div><b>{{ bi('Month') }}:</b> <span class="ltr">{{ $month }}</span></div>
        @if ($className)
            <div><b>{{ bi('Class') }}:</b> {{ $className }}</div>
        @endif
    </div>

    @include('schoolmanagement::pages.attendance.partials.grid', ['grid' => $grid])

    <div class="sign">
        <span>{{ bi('Teacher Signature') }}</span>
        <span>{{ bi('Principal Signature') }}</span>
    </div>
@endsection
