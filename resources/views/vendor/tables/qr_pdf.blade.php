<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Codes PDF</title>
    <style>
        /*body {
            font-family: Arial, sans-serif;
            margin: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            text-align: left;
            padding: 10px;
        }
        th {
            background-color: #f4f4f4;
        }
        td {
            border-bottom: 1px solid #ddd;
        }
        img {
            display: block;
            margin: auto;
            max-width: 100px;
            height: auto;
        }
        .qr-container {
            text-align: center;
        }*/


        body {
            font-family: Arial, sans-serif;
            margin: 50px;
            text-align: center;
        }
        .page {
            page-break-after: always;
            text-align: center;
        }
        h1 {
            margin-bottom: 50px;
        }
        img {
            display: block;
            margin: 50px auto;
            max-width: 500px; /* Adjust size as needed */
            height: auto;
        }
    </style>
</head>
<body>
<h1 style="text-align: center;">{{ $name }} Tables QR Codes</h1>

@foreach ($tables as $item)
    <div class="page">
        <h1>{{ $item->name }}</h1>
        @if(!empty($item->qr_code))
            <img src="{{ public_path(config('global.upload_path') . $item->qr_code) }}" alt="QR Code">
        @else
            <p>No QR Code Available</p>
        @endif
    </div>
@endforeach
</body>
</html>
