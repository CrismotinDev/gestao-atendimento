<!doctype html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>Lista de compras - {{ $list->name }}</title>
    <style>
        @page { margin: 28px; }
        body { color: #1f2937; font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1 { color: #111827; font-size: 22px; margin: 0 0 4px; }
        .subtitle { color: #6b7280; margin-bottom: 22px; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #1d2a3d; color: #fff; font-size: 11px; padding: 9px; text-align: left; }
        td { border-bottom: 1px solid #dbe1e8; padding: 9px; }
        .number, .money { text-align: right; }
        .total { border-top: 2px solid #1d2a3d; font-size: 14px; font-weight: bold; margin-top: 18px; padding-top: 12px; text-align: right; }
        .muted { color: #6b7280; }
    </style>
</head>
<body>
    <h1>Lista de compras</h1>
    <div class="subtitle">{{ $list->name }} · Cantinho Gestão</div>
    <table>
        <thead><tr><th>Descrição</th><th>Quantidade</th><th>Unidade</th><th>Preço unitário</th><th>Valor total</th></tr></thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if($item->category) <span class="muted">({{ $item->category }})</span>@endif</td>
                    <td class="number">{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }}</td>
                    <td>{{ $item->unit }}</td>
                    <td class="money">{{ $item->unit_price === null ? 'Preço não informado' : 'R$ ' . number_format((float) $item->unit_price, 2, ',', '.') }}</td>
                    <td class="money">{{ $item->unit_price === null ? '—' : 'R$ ' . number_format((float) $item->quantity * (float) $item->unit_price, 2, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="total">Total estimado: R$ {{ number_format($total, 2, ',', '.') }}</div>
</body>
</html>
