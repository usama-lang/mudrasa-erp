@extends('schoolmanagement::layouts.print')

@section('title', bi('Result Sheet') . ' — ' . $exam->name)
@section('campus', $exam->campus?->name ?? '')
@section('orientation', 'landscape')
@section('sheet_class', 'landscape')

@section('content')
    <div class="doc-title">{{ bi('Result Sheet') }} — {{ $exam->name }}</div>
    <div class="meta">
        <div><b>{{ bi('Class') }}:</b> {{ $exam->schoolClass?->name }}</div>
        <div><b>{{ bi('Session') }}:</b> <span class="ltr">{{ $exam->session }}</span></div>
        <div><b>{{ bi('Students') }}:</b> {{ $rows->count() }}</div>
        <div><b>{{ bi('Passed') }}:</b> {{ $rows->where('passed', true)->count() }}</div>
    </div>

    @include('schoolmanagement::pages.exams.partials.result-table', ['withActions' => false])

    <div class="sign">
        <span>{{ bi('Exam Supervisor') }}</span>
        <span>{{ bi('Principal Signature') }}</span>
    </div>
@endsection
