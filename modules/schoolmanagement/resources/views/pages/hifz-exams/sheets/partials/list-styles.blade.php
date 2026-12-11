{{-- Shared look of the portrait lists (entry sheet, seating list) and the overview. --}}
<style>
    .page { width: var(--w, 210mm); min-height: var(--h, 297mm); margin: 12px auto; padding: 8mm 10mm; background: #fff; break-after: page; }
    .head { text-align: center; border-bottom: 2px solid #1a365d; padding-bottom: 1mm; margin-bottom: 3mm; font-size: 14px; font-weight: 600; line-height: 2.1; color: #1a365d; }
    .head img { height: 13mm; display: block; margin: 0 auto; max-width: 100%; }
    .head small { display: block; font-size: 11px; font-weight: 400; color: #4a5568; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; line-height: 2; }
    thead { display: table-header-group; }
    tr { break-inside: avoid; }
    th, td { border: 1px solid #9ca3af; padding: 0 6px; text-align: start; }
    th { background: #1a365d; color: #fff; }
    .num { text-align: center; font-variant-numeric: tabular-nums; }
    .sign { display: flex; justify-content: space-between; margin-top: 12mm; font-size: 12px; line-height: 2; }
    .sign span { border-top: 1px solid #111; min-width: 45mm; text-align: center; }
    .ltr { direction: ltr; unicode-bidi: isolate; display: inline-block; }
    @media print { .page { margin: 0; padding: 0; width: auto; min-height: 0; } }
</style>
