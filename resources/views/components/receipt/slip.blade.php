{{--
    One receipt slip in the style of the madrasa's paper receipt book.
    Letterhead and footer come from config/receipt.php and the site logo.

    "FR-2026-00012" is printed as book "FR-2026", receipt "00012", like the book.
--}}
@props([
    'number',                    // full receipt number
    'date',                      // already formatted
    'name' => null,
    'amount' => 0,
    'amountNote' => null,        // e.g. discount
    'purpose' => null,           // what the money is for
    'purposeLabel' => 'بابت',
    'lastLabel' => 'کلاس نمبر',
    'last' => null,              // class, or another detail for non-students
    'meals' => false,            // show the breakfast / lunch / dinner boxes
    'receiver' => null,
    'balance' => 0,
    'copyLabel' => null,
    'cancelled' => false,
    'cancelReason' => null,
])
@php
    $logo = config('settings.site_icon') ?: config('settings.site_logo_lite');
    $titleImage = config('receipt.title_image');
    $hasTitleImage = $titleImage && file_exists(public_path($titleImage));
    $titleText = config('receipt.title_text') ?: (config('settings.app_name') ?: config('app.name'));
    $split = strrpos($number, '-');
    $book = $split ? substr($number, 0, $split) : '';
    $serial = $split ? substr($number, $split + 1) : $number;
    // Keep codes such as "20-HC" in their own order inside right-to-left text.
    $isolate = fn (string $text) => preg_replace('/[A-Za-z0-9][A-Za-z0-9\-]*/', "\u{2066}$0\u{2069}", $text);
    $money = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.') . '/-';
@endphp
<section class="slip" aria-label="رسید {{ $number }}">
    <div class="slip-frame">
        <header class="slip-head">
            @if ($logo)
                <div class="slip-logo"><img src="{{ $logo }}" alt=""></div>
            @endif
            <div class="slip-title">
                @if ($hasTitleImage)
                    <img src="{{ asset($titleImage) }}" alt="{{ $titleText }}">
                @else
                    <strong>{{ $titleText }}</strong>
                @endif
            </div>
        </header>

        <div class="slip-row">
            <div class="slip-field"><span class="slip-label">کتاب نمبر</span><span class="slip-value"><span class="ltr">{{ $book }}</span></span></div>
            <div class="slip-field"><span class="slip-label">رسید نمبر</span><span class="slip-value number"><span class="ltr">{{ $serial }}</span></span></div>
            <div class="slip-field"><span class="slip-label">تاریخ</span><span class="slip-value"><span class="ltr">{{ $date }}</span></span></div>
        </div>

        <div class="slip-row">
            <div class="slip-field"><span class="slip-label">اسم گرامی</span><span class="slip-value">{{ $name }}</span></div>
        </div>

        @if (filled($purpose))
            <div class="slip-row">
                <div class="slip-field"><span class="slip-label">{{ $purposeLabel }}</span><span class="slip-value small">{{ $purpose }}</span></div>
            </div>
        @endif

        <div class="slip-row">
            <div class="slip-field">
                <span class="slip-label">رقم مبلغ</span>
                <span class="slip-value amount">
                    <span class="ltr">{{ $money($amount) }}</span>
                    @if (filled($amountNote))<span class="slip-note">({{ $amountNote }})</span>@endif
                </span>
            </div>
            @if ($meals)
                <div class="slip-meals"><span>کھانا</span><ul><li>صبح</li><li>دوپہر</li><li>شام</li></ul></div>
            @endif
        </div>

        <div class="slip-row">
            <div class="slip-field"><span class="slip-label">{{ $lastLabel }}</span><span class="slip-value">{{ $last }}</span></div>
            @if ((float) $balance > 0)
                <div class="slip-field"><span class="slip-label">بقایا</span><span class="slip-value"><span class="ltr">{{ $money($balance) }}</span></span></div>
            @endif
            <div class="slip-field sign"><span class="slip-label">دستخط وصول کنندہ</span><span class="slip-value"></span></div>
        </div>

        <footer class="slip-foot">
            @foreach ((array) config('receipt.branches', []) as $branch)
                <div class="slip-branch">
                    <div class="slip-branch-label">{{ $branch['label'] }}</div>
                    <div class="slip-branch-name">{{ $branch['name'] }}</div>
                    <div class="slip-branch-address">{{ $isolate($branch['address']) }}</div>
                    <div class="slip-branch-phone ltr">{{ $branch['phone'] }}</div>
                </div>
            @endforeach
        </footer>

        @if ($cancelled)
            <div class="slip-stamp" role="status">منسوخ شدہ @if (filled($cancelReason))<small>{{ $cancelReason }}</small>@endif</div>
        @endif
    </div>
    <div class="slip-tag">
        <span>{{ $copyLabel }}@if (filled($receiver)) · وصول کنندہ: {{ $receiver }}@endif</span>
        <span class="ltr">{{ $number }}</span>
    </div>
</section>
