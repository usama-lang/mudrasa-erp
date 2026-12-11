@extends('schoolmanagement::layouts.print-page')

@section('title', bi('Result Card') . ' — ' . $row['name'])
@section('page_size', 'A4 portrait')

@section('styles')
<style>
    body { background: #f0f5f2; }
    .card { position: relative; width: 180mm; margin: 12px auto; padding: 9mm; background: #fff; border: 3px solid #198754; border-radius: 15px; line-height: 2; font-size: 14px; }
    .card::before { content: ""; position: absolute; inset: 0; background: url('{{ asset(config('schoolmanagement.hifz_exam.logo')) }}') center / 60mm no-repeat; opacity: .06; pointer-events: none; }
    .head { text-align: center; border-bottom: 2px solid #198754; padding-bottom: 2mm; margin-bottom: 4mm; }
    .head p { color: #c59d23; font-size: 18px; margin: 0; line-height: 2.2; }
    .head img { width: 130mm; max-width: 100%; }
    .head h1 { color: #198754; font-size: 21px; margin: 1mm 0 0; line-height: 2.1; }
    .info { display: grid; grid-template-columns: 1fr 1fr; gap: 2mm; margin-bottom: 4mm; }
    .info div { background: #f8fcf9; border: 1px solid #d3e6d8; border-radius: 6px; padding: 0 10px; }
    .tables { display: grid; grid-template-columns: 1fr 1fr; gap: 5mm; align-items: start; }
    table { width: 100%; border-collapse: collapse; }
    table + table { margin-top: 4mm; }
    th, td { border: 1px solid #dee2e6; padding: 0 6px; text-align: center; }
    th { background: #198754; color: #fff; }
    .total td { background: #fdf6e3; font-weight: 700; }
    .sign { display: flex; justify-content: space-between; margin-top: 12mm; font-size: 13px; }
    @media print { body { background: #fff; } .card { margin: 12mm auto; } }
</style>
@endsection

@section('content')
    @php
        $fmt = fn ($v) => rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.');
        $max = array_sum(array_column($structure['subjects'], 'total'));
        $halves = collect($structure['subjects'])->split(2);
        $status = $row['complete'] ? ($row['passed'] ? bi('Pass') : bi('Fail')) : ($row['is_absent'] ? bi('Absent') : bi('Not entered'));
        $letterhead = \Modules\SchoolManagement\Services\HifzExamSetupService::letterhead($row['campus']);
        $summary = [
            [bi('Total') . " ({$max})", $row['complete'] ? $fmt($row['obtained']) : '—'],
            [bi('Percent'), $row['complete'] ? $fmt($row['percentage']) . '%' : '—'],
            [bi('Grade'), $row['grade'] ?? '—'],
            [bi('Result'), $status],
            [bi('Overall position'), $row['overall_position'] ?? '—'],
            [bi('Category position'), $row['category_position'] ?? '—'],
            [bi('Class position'), $row['class_position'] ?? '—'],
        ];
    @endphp
    <main class="card">
        <div class="head">
            <p lang="ar">بِسْمِ اللهِ الرَّحْمٰنِ الرَّحِیْمِ</p>
            <img src="{{ asset($letterhead['banner']) }}" alt="{{ config('receipt.title_text') }}">
            <h1>{{ $exam->name }} @if ($exam->session) <bdi>{{ $exam->session }}</bdi> @endif</h1>
        </div>

        <div class="info">
            <div>{{ bi('Student name') }}: <strong>{{ $row['name'] }}</strong></div>
            <div>{{ bi('Father Name') }}: {{ $row['father'] ?: '—' }}</div>
            <div>{{ bi('Class') }}: <bdi>{{ $row['class'] }}</bdi></div>
            <div>{{ bi('Admission No.') }}: <bdi>{{ $row['admission_no'] }}</bdi></div>
            <div>{{ bi('Paras') }}: {{ $row['paras'] === null ? '—' : $fmt($row['paras']) }}</div>
            <div>{{ bi('Category') }}: <bdi dir="ltr">{{ $row['category'] ?? '—' }}</bdi></div>
        </div>

        <div class="tables">
            @foreach ($halves as $half)
                <div>
                    <table>
                        <thead><tr><th>{{ bi('Subject') }}</th><th>{{ bi('Marks') }}</th></tr></thead>
                        <tbody>
                            @foreach ($half as $subject)
                                @php $obtained = $row['subjects'][$subject['id']]['obtained']; @endphp
                                <tr><td>{{ $subject['name'] }} ({{ $subject['total'] }})</td><td>{{ $obtained === null ? '—' : $fmt($obtained) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                    @if ($loop->last)
                        <table class="total">
                            @foreach ($summary as [$label, $value])
                                <tr><td>{{ $label }}</td><td><bdi>{{ $value }}</bdi></td></tr>
                            @endforeach
                        </table>
                    @endif
                </div>
            @endforeach
        </div>

        <div class="sign">
            <span>{{ bi('Teacher (Moallim)') }}: ______________</span>
            <span>{{ bi('Supervisor (Nazim)') }}: ______________</span>
            <span>{{ bi('Guardian') }}: ______________</span>
        </div>
    </main>
@endsection
