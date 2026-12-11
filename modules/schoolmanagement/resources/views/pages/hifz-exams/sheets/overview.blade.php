@extends('schoolmanagement::layouts.print-page')

@section('page_margin', '8mm 10mm')
@section('title', bi('Category Overview') . ' — ' . $exam->name)

@section('styles')
    @include('schoolmanagement::pages.hifz-exams.sheets.partials.list-styles')
    <style>:root { --w: 297mm; --h: 209mm; }</style>
@endsection

@section('content')
    @php $subjects = $papers->first()['subjects'] ?? []; @endphp
    <section class="page">
        <div class="head">
            <img src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
            {{ bi('Category Overview') }} — {{ $exam->name }}
        </div>
        <table>
            <thead>
                <tr>
                    <th>{{ bi('Category') }}</th>
                    @foreach ($papers as $paper)
                        <th class="num">{{ bi('Para') }} <span class="ltr">{{ $paper['category'] }}</span></th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ bi('Students') }}</td>
                    @foreach ($papers as $paper)
                        <td class="num">{{ $paper['students']->count() }}</td>
                    @endforeach
                </tr>
                @foreach ($subjects as $s => $subject)
                    @if ($papers->contains(fn ($p) => count($p['subjects'][$s]['questions']) > 1))
                        <tr>
                            <td>{{ bi('Questions') }} ({{ $subject['name'] }})</td>
                            @foreach ($papers as $paper)
                                <td class="num">{{ count($paper['subjects'][$s]['questions']) }}</td>
                            @endforeach
                        </tr>
                        <tr>
                            <td>{{ bi('Marks per question') }}</td>
                            @foreach ($papers as $paper)
                                <td class="num">{{ implode('، ', array_column($paper['subjects'][$s]['questions'], 'marks')) }}</td>
                            @endforeach
                        </tr>
                    @endif
                    <tr>
                        <td>{{ $subject['name'] }}</td>
                        @foreach ($papers as $paper)
                            <td class="num">{{ $subject['total'] }}</td>
                        @endforeach
                    </tr>
                @endforeach
                <tr>
                    <td><strong>{{ bi('Total Marks') }}</strong></td>
                    @foreach ($papers as $paper)
                        <td class="num"><strong>{{ $paper['total'] }}</strong></td>
                    @endforeach
                </tr>
                <tr>
                    <td>{{ bi('Exam Date') }}</td>
                    @foreach ($papers as $paper)
                        <td class="num"><span class="ltr">{{ $exam->exam_date->format('d-m-Y') }}</span></td>
                    @endforeach
                </tr>
            </tbody>
        </table>
        @if ($withoutParas)
            <p>{{ bi('Paras not written') }}: {{ $withoutParas }}</p>
        @endif
    </section>
@endsection
