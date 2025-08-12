<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Receipt</title>
    <style>
        @page {
            size: 48mm 50mm;
            margin: 0;
        }

        body {
            width: 48mm;
            height: 50mm;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
            font-size: 9px;
            background: #fff;
        }

        .receipt {
            padding: 4px;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .bold {
            font-weight: bold;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 2px;
        }

        table th,
        table td {
            padding: 1px 2px;
            border-bottom: 1px dashed #000;
        }

        table th {
            text-align: left;
        }

        hr {
            border: 0;
            border-top: 1px dashed #000;
            margin: 4px 0;
        }

        .totals div {
            display: flex;
            justify-content: space-between;
        }

        .small {
            font-size: 8px;
        }

        .mt-2 {
            margin-top: 2px;
        }

        .mt-4 {
            margin-top: 4px;
        }
    </style>
</head>

<body>
    <div class="receipt">
        <div class="text-center bold">{{ $settings->shop_name }}</div>
        <div class="text-center small">{{ $settings->address }}</div>

        <hr>

        <div class="small">
            No: {{ $transaction->invoice_code }}<br>
            {{ now()->format('d-m-Y') }}
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item</th>
                    <th>Qty</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $index => $item)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $item->product->name ?? '-' }}<br><span class="small">Rp {{ number_format($item->price_per_item, 0, ',', '.') }}</span></td>
                        <td>{{ $item->quantity }}</td>
                        <td class="text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <hr>

        <div class="totals small">
            <div><span class="bold">TOTAL</span><span>Rp {{ number_format($transaction->total, 0, ',', '.') }}</span></div>

            @if ($transaction->discount_total)
                <div><span>Diskon</span><span>Rp {{ number_format($transaction->discount_total, 0, ',', '.') }}</span></div>
            @endif
        </div>

        <hr>

        <div class="totals small">
            <div><span>Bayar</span><span>Rp {{ number_format($transaction->cash_received, 0, ',', '.') }}</span></div>
            <div><span class="bold">Total Harga</span><span>Rp {{ number_format($transaction->grand_total, 0, ',', '.') }}</span></div>
            <div><span>Kembalian</span><span>Rp {{ number_format($transaction->change, 0, ',', '.') }}</span></div>
        </div>

        <div class="text-center small mt-2">Terima kasih!</div>
    </div>
</body>

</html>
