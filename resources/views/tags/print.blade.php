<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 0; }
        html, body { margin: 0; padding: 0; font-family: 'DejaVu Sans', Arial, sans-serif; color: #000; background: #fff; }
        table.grid { border-collapse: separate; border-spacing: {{ $layout['gap_x'] }}mm {{ $layout['gap_y'] }}mm; margin-top: {{ $layout['margin_top'] - $layout['gap_y'] / 2 }}mm; margin-left: {{ $layout['margin_left'] - $layout['gap_x'] / 2 }}mm; width: {{ $layout['grid_w'] + $layout['gap_x'] }}mm; table-layout: fixed; }
        td.tag { width: {{ $layout['tag_w'] }}mm; height: {{ $layout['tag_h'] }}mm; padding: 0; vertical-align: top; }
        .label { width: {{ $layout['tag_w'] }}mm; height: {{ $layout['tag_h'] }}mm; border: 0.2mm dashed #bbb; overflow: hidden; text-align: center; }
        .band { background: #f5d34d; width: 100%; font-size: {{ $layout['band_pt'] }}pt; font-weight: bold; line-height: 1.2; padding: 0.9mm 1mm; white-space: nowrap; overflow: hidden; }
        .price { font-size: {{ $layout['price_pt'] }}pt; font-weight: bold; line-height: 1.15; margin-top: 0.6mm; }
        .unit { font-size: {{ $layout['unit_pt'] }}pt; color: #333; line-height: 1; }
        .barcode { width: {{ $layout['tag_w'] * 0.9 }}mm; height: {{ $layout['barcode_h'] }}mm; display: block; margin: 0.6mm auto 0; }
        .digits { font-size: {{ $layout['digits_pt'] }}pt; letter-spacing: 0.25mm; line-height: 1.2; margin-top: 0.8mm; }
        .error { font-size: {{ $layout['digits_pt'] }}pt; color: #9a1b1b; }
    </style>
</head>
<body>
<table class="grid">
    @foreach (array_chunk($tags, $layout['columns']) as $row)
        <tr>
            @foreach ($row as $tag)
                <td class="tag">
                    <div class="label">
                        <div class="band">{{ \Illuminate\Support\Str::limit($tag['name'], $layout['name_max'], '') }}</div>
                        <div class="price">${{ number_format($tag['price'], 2, '.', ',') }}</div>
                        @if ($tag['unit'])
                            <div class="unit">{{ $tag['unit'] }}</div>
                        @endif
                        @if ($tag['barcode_src'])
                            <img class="barcode" src="{{ $tag['barcode_src'] }}">
                            @if ($tag['show_digits'])
                                <div class="digits">{{ $tag['barcode'] }}</div>
                            @endif
                        @else
                            <div class="error">Código no compatible</div>
                        @endif
                    </div>
                </td>
            @endforeach
            @for ($i = count($row); $i < $layout['columns']; $i++)
                <td class="tag"></td>
            @endfor
        </tr>
    @endforeach
</table>
</body>
</html>
