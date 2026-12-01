{{--
    One copy of a fee receipt. Kept in its own partial so the design can be
    swapped later without touching the controller or the page around it.
    Available: $receipt (with student, lines, campus, collectedBy), $methods, $copyLabel, $balanceAfter
--}}
@php
    $money = fn ($v) => number_format((float) $v, 0);
    $student = $receipt->student;
@endphp
<section class="receipt-copy">
    <div class="receipt-title">
        <span>{{ bi('Fee Receipt') }}</span>
        <span class="copy-label">{{ $copyLabel }}</span>
    </div>

    <div class="meta">
        <div><b>{{ bi('Receipt No.') }}:</b> <span class="ltr">{{ $receipt->receipt_no }}</span></div>
        <div><b>{{ bi('Date') }}:</b> <span class="ltr">{{ $receipt->payment_date->format('d-m-Y') }}</span></div>
        <div><b>{{ bi('Name') }}:</b> {{ $student?->student_name }}</div>
        <div><b>{{ bi('Father Name') }}:</b> {{ $student?->father_name }}</div>
        <div><b>{{ bi('Class') }}:</b> {{ $student?->schoolClass?->name }}@if ($student?->section) — {{ $student->section->name }}@endif</div>
        <div><b>{{ bi('Admission No.') }}:</b> <span class="ltr">{{ $student?->admission_no }}</span></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ bi('Month') }}</th>
                <th class="num">{{ bi('Due') }}</th>
                <th class="num">{{ bi('Discount') }}</th>
                <th class="num">{{ bi('Paid') }}</th>
                <th class="num">{{ bi('Balance') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($receipt->lines as $line)
                <tr>
                    <td>{{ $line->fee_month->locale(app()->getLocale())->translatedFormat('F Y') }}</td>
                    <td class="num">{{ $money($line->month_due ?? $line->total_due) }}</td>
                    <td class="num">{{ $money($line->discount) }}</td>
                    <td class="num">{{ $money($line->amount_paid) }}</td>
                    <td class="num">{{ $money($line->balance) }}</td>
                </tr>
            @endforeach
            <tr class="totals">
                <td>{{ bi('Total') }}</td>
                <td class="num">{{ $money($receipt->total_due) }}</td>
                <td class="num">{{ $money($receipt->discount) }}</td>
                <td class="num">{{ $money($receipt->amount_paid) }}</td>
                <td class="num">{{ $money(max((float) $receipt->total_due - (float) $receipt->discount - (float) $receipt->amount_paid, 0)) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="meta" style="margin-top: 6px;">
        <div><b>{{ bi('Payment Method') }}:</b> {{ $methods[$receipt->payment_method] ?? $receipt->payment_method }}</div>
        <div><b>{{ bi('Received by') }}:</b> {{ $receipt->collectedBy?->full_name }}</div>
        @if ($balanceAfter > 0)
            <div><b>{{ bi('Total still due') }}:</b> <span class="badge-fail">{{ $money($balanceAfter) }}</span></div>
        @endif
        @if ($receipt->notes)
            <div><b>{{ bi('Notes') }}:</b> {{ $receipt->notes }}</div>
        @endif
    </div>

    <div class="sign">
        <span>{{ bi('Payer Signature') }}</span>
        <span>{{ bi('Accountant Signature') }}</span>
    </div>
</section>
