@extends('schoolmanagement::layouts.print-page')

@section('page_margin', '8mm 10mm')
@section('title', bi('Seating List') . ' — ' . $exam->name)
@section('page_size', 'A4 portrait')

@section('toolbar_note')
    @if ($withoutParas)
        <div>{{ bi('Students left out because their paras are not written:') }} {{ $withoutParas }}</div>
    @endif
@endsection

@section('styles')
    @include('schoolmanagement::pages.hifz-exams.sheets.partials.list-styles')
@endsection

@section('content')
    @forelse ($papers as $paper)
        <section class="page">
            <div class="head">
                <img src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
                {{ bi('Seating List') }} — {{ $exam->name }}
                <small>{{ bi('Category') }}: <span class="ltr">{{ $paper['category'] }}</span> · {{ bi('Students') }}: {{ $paper['students']->count() }}</small>
            </div>
            <table>
                <thead>
                    <tr>
                        <th class="num">#</th>
                        <th>{{ bi('Name') }}</th>
                        <th>{{ bi('Father Name') }}</th>
                        <th>{{ bi('Class') }}</th>
                        <th class="num">{{ bi('Paras') }}</th>
                        <th class="num">{{ bi('Seat No.') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($paper['students']->values() as $i => $student)
                        <tr>
                            <td class="num">{{ $i + 1 }}</td>
                            <td>{{ $student['name'] }}</td>
                            <td>{{ $student['father'] }}</td>
                            <td>{{ $student['class'] }}</td>
                            <td class="num">{{ $student['paras'] }}</td>
                            <td></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <p class="empty">{{ bi('No records found.') }}</p>
    @endforelse
@endsection
