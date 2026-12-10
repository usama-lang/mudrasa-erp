{{--
    One copy of a fee receipt, printed on the shared madrasa slip.
    Available: $receipt (with student, lines, collectedBy), $methods, $copyLabel, $balanceAfter
--}}
@php
    $student = $receipt->student;
    $months = $receipt->lines->map(fn ($line) => $line->fee_month->locale('ur')->translatedFormat('F Y'));
    // A long run of months is shown as "first to last" so it stays on one line.
    $monthsText = $months->count() > 4 ? $months->first() . ' تا ' . $months->last() . ' (' . $months->count() . ' ماہ)' : $months->implode('، ');
@endphp
<x-receipt.slip
    :number="$receipt->receipt_no"
    :date="$receipt->payment_date->format('d-m-Y')"
    :name="trim($student?->student_name . ($student?->father_name ? ' ولد ' . $student->father_name : ''))"
    purpose-label="بابت ماہ"
    :purpose="$monthsText"
    :amount="$receipt->amount_paid"
    :amount-note="(float) $receipt->discount > 0 ? 'رعایت ' . number_format((float) $receipt->discount) : null"
    :last="trim($student?->schoolClass?->name . ($student?->section ? ' — ' . $student->section->name : ''))"
    :meals="true"
    :balance="$balanceAfter"
    :receiver="$receipt->collectedBy?->full_name"
    :copy-label="$copyLabel"
    :cancelled="$receipt->isCancelled()"
    :cancel-reason="$receipt->cancel_reason"
/>
