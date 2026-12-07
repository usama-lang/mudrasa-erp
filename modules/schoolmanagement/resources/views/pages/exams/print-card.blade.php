@extends('schoolmanagement::layouts.print')

@section('title', bi('Result Card') . ' — ' . $exam->name)
@section('campus', $exam->campus?->name ?? '')

@section('content')
    @php $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.'); @endphp

    @foreach ($rows as $row)
        <section style="{{ $loop->last ? '' : 'page-break-after: always; break-after: page;' }}">
            <div class="doc-title">{{ bi('Result Card') }} — {{ $exam->name }}</div>
            <div class="meta">
                <div><b>{{ bi('Name') }}:</b> {{ $row['student']->student_name }}</div>
                <div><b>{{ bi('Father Name') }}:</b> {{ $row['student']->father_name }}</div>
                <div><b>{{ bi('Class') }}:</b> {{ $exam->schoolClass?->name }}</div>
                <div><b>{{ bi('Admission No.') }}:</b> <span class="ltr">{{ $row['student']->admission_no }}</span></div>
                <div><b>{{ bi('Session') }}:</b> <span class="ltr">{{ $exam->session }}</span></div>
                <div><b>{{ bi('Date') }}:</b> <span class="ltr">{{ $exam->start_date?->format('d-m-Y') }}</span></div>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>{{ bi('Subject') }}</th>
                        <th class="num">{{ bi('Total Marks') }}</th>
                        <th class="num">{{ bi('Pass Marks') }}</th>
                        <th class="num">{{ bi('Obtained') }}</th>
                        <th class="num">{{ bi('Remarks') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($subjects as $subject)
                        @php $cell = $row['cells'][$subject->id]; @endphp
                        <tr>
                            <td>{{ $subject->name }}</td>
                            <td class="num">{{ $subject->total_marks }}</td>
                            <td class="num">{{ $subject->pass_marks }}</td>
                            <td class="num {{ $cell['failed'] ? 'badge-fail' : '' }}">
                                @if ($cell['absent']) {{ bi('Absent') }} @elseif ($cell['value'] === null) — @else {{ $fmt($cell['value']) }} @endif
                            </td>
                            <td class="num">{{ $cell['failed'] ? bi('Fail') : ($cell['value'] !== null ? bi('Pass') : '') }}</td>
                        </tr>
                    @endforeach
                    <tr class="totals">
                        <td>{{ bi('Total') }}</td>
                        <td class="num">{{ $max_total }}</td>
                        <td class="num"></td>
                        <td class="num">{{ $fmt($row['obtained']) }}</td>
                        <td class="num"></td>
                    </tr>
                </tbody>
            </table>

            <div class="meta" style="margin-top: 10px;">
                <div><b>{{ bi('Percentage') }}:</b> {{ $fmt($row['percentage']) }}%</div>
                <div><b>{{ bi('Grade') }}:</b> <span class="{{ $row['passed'] ? 'badge-pass' : 'badge-fail' }}">{{ $row['grade'] ?? bi('Incomplete') }}</span></div>
                <div><b>{{ bi('Position') }}:</b> {{ $row['position'] ? $row['position'] . ' / ' . $class_size : '—' }}</div>
                <div><b>{{ bi('Result') }}:</b> <span class="{{ $row['passed'] ? 'badge-pass' : 'badge-fail' }}">{{ $row['passed'] ? bi('Pass') : bi('Fail') }}</span></div>
            </div>

            <div class="sign">
                <span>{{ bi('Class Teacher') }}</span>
                <span>{{ bi('Principal Signature') }}</span>
            </div>
        </section>
    @endforeach
@endsection
