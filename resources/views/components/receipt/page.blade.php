{{--
    Stand-alone print page for receipt slips (no admin layout around it).
    Slots: $toolbar (extra buttons), default (one or more <x-receipt.slip>).
--}}
@props(['title', 'autoPrint' => false])
<!doctype html>
<html lang="ur" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@700&family=Michroma&family=Noto+Kufi+Arabic:wght@700&family=Noto+Nastaliq+Urdu:wght@400..700&family=Outfit:wght@400..700&display=swap" rel="stylesheet">
    <style>
        :root { --paper: {{ config('receipt.paper') }}; --ink: {{ config('receipt.ink') }}; --pen: #1b4fa8; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #d9dbe0; color: var(--ink); font-family: Outfit, "Noto Nastaliq Urdu", serif; }
        .ltr { direction: ltr; unicode-bidi: isolate; }

        .toolbar { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; padding: 12px; }
        .toolbar a, .toolbar button { font: inherit; line-height: 1.9; padding: 2px 16px; border-radius: 6px; border: 1px solid #c3c7d0; background: #fff; color: #111827; text-decoration: none; cursor: pointer; }
        .toolbar .primary { background: var(--ink); border-color: var(--ink); color: #fff; }
        .toolbar .danger { background: #b91c1c; border-color: #b91c1c; color: #fff; }
        .toolbar :focus-visible { outline: 2px solid var(--ink); outline-offset: 2px; }
        .notice { text-align: center; color: #047857; font-weight: 700; margin: 0 0 8px; }

        .slips { display: flex; flex-direction: column; align-items: center; gap: 6mm; padding: 0 8px 24px; }
        .slip { position: relative; width: 186mm; max-width: 100%; background: var(--paper); padding: 5mm 5mm 6.5mm; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .slip-frame { position: relative; border: 0.35mm solid var(--ink); padding: 4mm 6mm 2.5mm; }

        .slip-head { display: flex; align-items: center; justify-content: space-between; gap: 5mm; }
        .slip-title { flex: 1; min-width: 0; text-align: center; }
        .slip-title img { display: block; width: 100%; max-height: 29mm; object-fit: contain; }
        .slip-title strong { font-family: Amiri, "Noto Nastaliq Urdu", serif; font-size: 12mm; line-height: 1.5; }
        /* The logo is printed in the same navy ink: grey it, then tint dark areas navy. */
        .slip-logo { position: relative; isolation: isolate; flex: none; width: 25mm; height: 25mm; border-radius: 50%; overflow: hidden; background: #fff; mix-blend-mode: multiply; }
        .slip-logo img { width: 100%; height: 100%; object-fit: contain; filter: grayscale(1) contrast(1.35); }
        .slip-logo::after { content: ""; position: absolute; inset: 0; background: var(--ink); mix-blend-mode: lighten; }

        .slip-row { display: flex; align-items: flex-end; gap: 3mm; margin-top: 2.6mm; }
        .slip-field { display: flex; align-items: flex-end; flex: 1; gap: 1.5mm; min-width: 0; }
        .slip-field.sign { flex: 1.9; }
        .slip-label { flex: none; font-size: 4mm; line-height: 1.9; }
        .slip-value { flex: 1; min-width: 0; min-height: 8mm; border-bottom: 0.35mm solid var(--ink); text-align: center; color: var(--pen); font-size: 4.4mm; font-weight: 600; line-height: 1.8; }
        .slip-value.small { font-size: 3.7mm; }
        .slip-value.number { color: #1c1c1c; font-size: 5.4mm; letter-spacing: 0.6mm; line-height: 1.4; }
        .slip-value.amount { font-size: 7mm; font-weight: 700; line-height: 1.25; }
        .slip-note { font-size: 3.1mm; font-weight: 500; }

        .slip-meals { flex: none; text-align: center; }
        .slip-meals > span { display: block; font-size: 3.8mm; line-height: 1.8; }
        .slip-meals ul { display: flex; gap: 0.8mm; margin: 0; padding: 0; list-style: none; }
        .slip-meals li { border: 0.3mm solid var(--ink); min-width: 12mm; padding: 0.6mm 1.5mm 0; font-size: 3.3mm; line-height: 2.2; }

        .slip-foot { display: grid; grid-template-columns: 1fr 1.25fr; margin-top: 3mm; }
        .slip-branch { padding: 0 3mm; text-align: center; }
        .slip-branch + .slip-branch { border-inline-start: 0.4mm solid var(--ink); }
        .slip-branch-label { display: flex; align-items: center; gap: 2mm; font-family: "Noto Kufi Arabic", sans-serif; font-size: 2.9mm; font-weight: 700; }
        .slip-branch-label::after { content: ""; flex: 1; border-top: 0.25mm solid var(--ink); }
        .slip-branch-name { font-family: Amiri, serif; font-size: 4.9mm; font-weight: 700; line-height: 1.35; }
        .slip-branch-address { font-family: Amiri, serif; font-size: 3.4mm; font-weight: 700; line-height: 1.35; }
        .slip-branch-phone { font-family: Michroma, Outfit, sans-serif; font-size: 3.7mm; font-weight: 700; line-height: 1.5; }

        .slip-tag { position: absolute; bottom: 0.6mm; inset-inline: 6mm; display: flex; justify-content: space-between; font-size: 2.5mm; line-height: 1.6; opacity: 0.8; }
        .slip-stamp { position: absolute; top: 64%; left: 21%; transform: translate(-50%, -50%) rotate(-12deg); border: 0.8mm solid #b91c1c; border-radius: 2mm; color: #b91c1c; opacity: 0.85; padding: 0 6mm; font-size: 8mm; font-weight: 700; line-height: 1.9; text-align: center; }
        .slip-stamp small { display: block; font-size: 3.2mm; }

        @media (max-width: 720px) {
            .slip-row, .slip-foot { display: flex; flex-wrap: wrap; }
            .slip-field { flex-basis: 100%; }
            .slip-logo { width: 18mm; height: 18mm; }
        }
        @media print {
            @page { size: A4 portrait; margin: 8mm; }
            body { background: none; }
            .toolbar, .notice { display: none; }
            .slips { padding: 0; }
            .slip { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="primary" onclick="window.print()">پرنٹ</button>
        {{ $toolbar ?? '' }}
    </div>

    @if (session('success'))
        <p class="notice" role="status">{{ session('success') }}</p>
    @endif

    <main class="slips">
        {{ $slot }}
    </main>

    @if ($autoPrint)
        {{-- Wait for the Urdu fonts, otherwise the first print uses a fallback face. --}}
        <script>window.addEventListener('load', () => (document.fonts?.ready ?? Promise.resolve()).then(() => setTimeout(() => window.print(), 200)));</script>
    @endif
</body>
</html>
