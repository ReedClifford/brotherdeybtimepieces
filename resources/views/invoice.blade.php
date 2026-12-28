<!doctype html>
<html lang="en"><head><meta charset="utf-8"><title>Invoice {{ $order->code }}</title>
<style>
@page { margin: 48pt; }
body { font: 10pt "DejaVu Sans"; color: #151515; margin: 0; }
table { width: 100%; border-collapse: collapse; table-layout: fixed; }
td, th { text-align: left; padding: 10pt 0; word-wrap: break-word; }
td:last-child, th:last-child { text-align:right; }
tr { page-break-inside: avoid; }
.brand { font-weight:bold; letter-spacing:1.5pt; }
.label, th { font-size:8pt; letter-spacing:1pt; text-transform:uppercase; color:#555; }
h1 { font-size:32pt; font-weight:normal; margin: 20pt 0 0; }
h2 { font-size:14pt; margin:28pt 0 6pt; }
.rule { border-bottom:2pt solid black; }
.line td, th { border-bottom: .6pt solid #ddd; }
.badge { background:#e2f5ea; color:#125038; font-weight:bold; padding:6pt 12pt; }
.total { page-break-inside:avoid; margin-top:18pt; }
.total table { background:#141414; color:white; }
.total td { padding:12pt 15pt; }
</style></head><body>
<table class="rule"><tr><td class="brand">BROTHER DEYB</td><td>TIMEPIECES</td></tr></table>
<h1>Invoice</h1>
<table><tr><td>{{ $order->code }}</td><td><span class="badge">PAID IN FULL</span></td></tr></table>
<table class="line"><tr><td><div class="label">Billed to</div>{{ $order->customer }}</td>
<td>Issued {{ $order->sold }}<br>Ordered {{ $order->ordered }}</td></tr></table>
<h2>Order details</h2>
<table class="line"><thead><tr><th style="width:60%">Watch</th><th style="width:12%">Qty</th><th>Amount</th></tr></thead>
<tr><td>{{ $order->item }}@if(($order->serial_number ?? null) !== null && $order->serial_number !== '')<br><span class="label">Serial:</span> {{ $order->serial_number }}@endif</td><td>1</td><td>₱{{ number_format($order->price) }}</td></tr></table>
<h2>Payment history</h2>
<table class="line"><thead><tr><th>Date</th><th>Payment</th><th>Amount</th></tr></thead>
<tbody>@foreach($payments as $payment)
<tr><td>{{ $payment->paid_on }}</td><td>{{ $payment->kind }}</td><td>₱{{ number_format($payment->amount) }}</td></tr>
@endforeach</tbody></table>
<div class="total"><table><tr><td>Total paid</td><td><b>₱{{ number_format($order->price) }}</b></td></tr>
<tr><td>Balance due</td><td>₱0</td></tr></table>
@if($order->expires)<p>Warranty through {{ $order->expires }}</p>@endif
<p>Keep this invoice private. Its reference code also opens your order details.</p></div>
</body></html>
