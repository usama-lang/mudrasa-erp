{{--
    Bare print page: the view draws each sheet itself, edge to edge.
    Sections: title, page_size (default "A4 landscape"), page_margin (default 0), styles, toolbar_note, content.
--}}
<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Services\LanguageService::isRtl() ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | {{ config('receipt.title_text') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Nastaliq+Urdu:wght@400..700&family=Outfit:wght@400..700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #e5e7eb; color: #111; font-family: Outfit, "Noto Nastaliq Urdu", serif; /* Outfit has no Urdu letters, so Urdu falls to Nastaliq */ }
        .toolbar { text-align: center; margin: 12px; font-size: 13px; line-height: 2; }
        .toolbar button { font: inherit; padding: 2px 22px; border: 0; border-radius: 6px; background: #1a365d; color: #fff; cursor: pointer; }
        .toolbar button:focus-visible { outline: 2px solid #c9a84c; outline-offset: 2px; }
        .empty { text-align: center; padding: 40px; }
        @page { size: @yield('page_size', 'A4 landscape'); margin: @yield('page_margin', '0'); }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
        }
    </style>
    @yield('styles')
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">{{ bi('Print') }}</button>
        @yield('toolbar_note')
    </div>
    @yield('content')
</body>
</html>
