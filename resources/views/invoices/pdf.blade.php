<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->nomor }}</title>
    <style>
        @page { size: A4 portrait; margin: 19mm; }
        body { color: #17231e; font: 11pt "DejaVu Sans", sans-serif; line-height: 1.5; }
        h1 { margin: 0; font-size: 25pt; line-height: 1.15; overflow-wrap: break-word; }
        p { margin: 0; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { padding: 9pt 10pt; vertical-align: top; overflow-wrap: break-word; }
        .document-header { border-top: 4pt solid #17543d; margin-bottom: 20pt; }
        .document-header td { padding: 13pt 0 0; }
        .brand { margin-bottom: 7pt; color: #17543d; font-weight: bold; }
        .label { color: #465951; font-size: 9pt; font-weight: bold; }
        .meta td { background: #f0f4f1; border: 1pt solid #cbd6ce; }
        .parties { margin: 16pt 0 21pt; }
        .parties td { padding-left: 0; }
        .detail { border-bottom: 1pt solid #cbd6ce; }
        .detail th { background: #e6eee8; text-align: left; }
        .detail tbody tr { page-break-inside: avoid; }
        .detail .number { text-align: right; }
        .material { width: 44%; }
        .total { margin-top: 16pt; background: #e6eee8; page-break-inside: avoid; }
        .total td { padding: 12pt; }
        .total-value { color: #17543d; font-size: 17pt; font-weight: bold; text-align: right; }
    </style>
</head>
<body>
@php
    use App\Support\Format;

    $issuedAt = $po->invoiceIssuance?->waktu?->avoidMutation()->setTimezone('Asia/Jakarta');
@endphp
    <table class="document-header" role="presentation">
        <tr>
            <td>
                <p class="brand">SymbioNusa</p>
                <h1>Invoice {{ $invoice->nomor }}</h1>
            </td>
        </tr>
    </table>

    <table class="meta" role="presentation">
        <tr>
            <td><p class="label">No. PO</p>{{ $po->formattedNumber() }}</td>
            <td><p class="label">Tanggal terbit</p>{{ $issuedAt ? Format::date($issuedAt) : 'Tanggal terbit tidak tersedia' }}</td>
            <td><p class="label">Jatuh tempo</p>{{ $invoice->jatuh_tempo ? Format::date($invoice->jatuh_tempo) : 'Tanpa jatuh tempo' }}</td>
        </tr>
    </table>

    <table class="parties" role="presentation">
        <tr>
            <td><p class="label">Seller</p>{{ $po->seller?->nama ?? 'Tidak tersedia' }}</td>
            <td><p class="label">Buyer</p>{{ $po->buyer?->nama ?? 'Tidak tersedia' }}</td>
        </tr>
    </table>

    <table class="detail">
        <thead>
            <tr>
                <th scope="col" class="material">Material</th>
                <th scope="col" class="number">Volume nominal</th>
                <th scope="col" class="number">Harga per kg</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $po->rfqContract?->listing?->judul ?? 'Tidak tersedia' }}</td>
                <td class="number">{{ Format::number($po->volume_kg, 2) }} kg</td>
                <td class="number">Rp {{ Format::number($po->harga_per_kg, 2) }}</td>
            </tr>
        </tbody>
    </table>

    <table class="total" role="presentation">
        <tr>
            <td><p class="label">Total tagihan</p>{{ $invoice->invoiceStatus()->label() }}</td>
            <td class="total-value">Rp {{ Format::number($invoice->total, 2) }}</td>
        </tr>
    </table>
</body>
</html>
