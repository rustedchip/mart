<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('repair-business.purchasing_print-title') }} {{ $po->po_number }}</title>
    <style>
        @page { size: letter; margin: 0; }
        html, body { margin: 0; padding: 0; color: #334155; font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11px; line-height: 1.4; }
        body { margin: 9mm 10mm; }
        table { border-collapse: collapse; width: 100%; }
        .right { text-align: right; }
        .muted { color: #64748b; }
        .small { font-size: 9px; }
        .bold { font-weight: bold; }
        .header td { vertical-align: top; }
        .title { font-size: 20px; font-weight: bold; color: #0f172a; }
        .lines th { background: #f1f5f9; padding: 6px; text-align: left; border-bottom: 1px solid #cbd5e1; }
        .lines td { padding: 6px; border-bottom: 1px solid #e2e8f0; }
        .totals td { padding: 4px 6px; }
        .grand td { font-size: 13px; font-weight: bold; border-top: 2px solid #0f172a; }
        .box { margin-top: 14px; padding: 8px; border: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td>
                <div class="bold">{{ $profile->name ?? '' }}</div>
                <div class="muted small">{{ $profile->address ?? '' }}</div>
                <div class="muted small">{{ $profile->phone ?? '' }} {{ $profile->email ?? '' }}</div>
            </td>
            <td class="right">
                <div class="title">{{ __('repair-business.purchasing_print-title') }}</div>
                <div class="bold">{{ $po->po_number }}</div>
                <div class="muted small">{{ __('repair-business.purchasing_print-status') }}: {{ $po->status }}</div>
            </td>
        </tr>
    </table>

    <table style="margin-top: 14px;">
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="muted small">{{ __('repair-business.purchasing_print-supplier') }}</div>
                <div class="bold">{{ $po->supplier->name }}</div>
                <div class="small">{{ $po->supplier->contact_name }}</div>
                <div class="small">{{ $po->supplier->address }}</div>
                <div class="small">{{ $po->supplier->phone }} {{ $po->supplier->email }}</div>
            </td>
            <td style="vertical-align: top;">
                <div class="small"><span class="muted">{{ __('repair-business.purchasing_print-order-date') }}:</span> {{ $po->order_date ? \Carbon\Carbon::parse($po->order_date)->format('Y-m-d') : '' }}</div>
                <div class="small"><span class="muted">{{ __('repair-business.purchasing_print-expected-date') }}:</span> {{ $po->expected_date ? \Carbon\Carbon::parse($po->expected_date)->format('Y-m-d') : '' }}</div>
                <div class="small">{{ $po->currency ?? '' }}</div>
            </td>
        </tr>
    </table>

    <table class="lines" style="margin-top: 16px;">
        <thead>
            <tr>
                <th>{{ __('repair-business.purchasing_print-product') }}</th>
                <th>{{ __('repair-business.purchasing_print-barcode') }}</th>
                <th class="right">{{ __('repair-business.purchasing_print-qty') }}</th>
                <th class="right">{{ __('repair-business.purchasing_print-unit-cost') }}</th>
                <th class="right">{{ __('repair-business.purchasing_print-tax') }}</th>
                <th class="right">{{ __('repair-business.purchasing_print-line-total') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($po->items as $item)
                @if ($item->status !== 'cancelled')
                    <tr>
                        <td>{{ $item->name }}</td>
                        <td class="small">{{ $item->barcode }}</td>
                        <td class="right">{{ rtrim(rtrim(number_format((float) $item->ordered_qty, 3, '.', ''), '0'), '.') }}</td>
                        <td class="right">{{ number_format((float) $item->estimated_unit_cost, 2, '.', ',') }}</td>
                        <td class="right">{{ rtrim(rtrim(number_format((float) $item->tax_rate, 2, '.', ''), '0'), '.') }}</td>
                        <td class="right">{{ number_format((float) $item->ordered_qty * (float) $item->estimated_unit_cost * (1 + (float) $item->tax_rate / 100), 2, '.', ',') }}</td>
                    </tr>
                @endif
            @endforeach
        </tbody>
    </table>

    <table class="totals" style="margin-top: 10px;">
        <tr>
            <td></td>
            <td style="width: 35%;">
                <table>
                    <tr><td>{{ __('repair-business.purchasing_print-subtotal') }}</td><td class="right">{{ number_format($totals['estimated_subtotal'], 2, '.', ',') }}</td></tr>
                    <tr><td>{{ __('repair-business.purchasing_print-tax-total') }}</td><td class="right">{{ number_format($totals['estimated_tax'], 2, '.', ',') }}</td></tr>
                    <tr class="grand"><td>{{ __('repair-business.purchasing_print-total') }}</td><td class="right">{{ number_format($totals['estimated_total'], 2, '.', ',') }}</td></tr>
                </table>
            </td>
        </tr>
    </table>

    @if (!empty($po->notes))
        <div class="box">
            <div class="muted small">{{ __('repair-business.purchasing_print-notes') }}</div>
            <div>{{ $po->notes }}</div>
        </div>
    @endif
</body>
</html>
