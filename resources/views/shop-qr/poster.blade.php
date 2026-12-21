@php
    // A long store name steps down in size, so the poster always stays one page.
    $length = mb_strlen($storeName);
    $nameSize = $length > 90 ? 16 : ($length > 45 ? 22 : ($length > 24 ? 28 : 36));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $storeName }}</title>
    <style>
        @page { margin: 14mm; }
        * { font-family: DejaVu Sans, sans-serif; }
        body { margin: 0; color: #111827; text-align: center; }
        .logo { height: 26mm; }
        .marketplace { font-size: 28px; font-weight: bold; }
        .name { margin: 8mm 0 5mm; font-weight: bold; line-height: 1.2; word-wrap: break-word; }
        .qr { width: 150mm; height: 150mm; border: 1px solid #d1d5db; }
        .scan { margin: 8mm 0 3mm; font-size: 22px; font-weight: bold; }
        .link { font-size: 15px; color: #374151; word-wrap: break-word; }
    </style>
</head>
<body>
    @if ($logo)
        <img class="logo" src="{{ $logo }}" alt="{{ $marketplace }}">
    @else
        <div class="marketplace">{{ $marketplace }}</div>
    @endif
    <div class="name" style="font-size: {{ $nameSize }}px">{{ $storeName }}</div>
    <img class="qr" src="{{ $qr }}" alt="QR code">
    <div class="scan">Scan to see our shop and order online</div>
    <div class="link">{{ $linkLabel }}</div>
</body>
</html>
