<!DOCTYPE html>
<html>
<head>
    <title>QR Code</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            text-align: center;
            margin: 0;
            padding: 20px;
        }
        .qr-code {
            margin: 20px auto;
            width: 300px;
        }
        .table-name {
            font-size: 18px;
            font-weight: bold;
            margin-top: 20px;
        }
    </style>
</head>
<body>
<h1>QR Code for Table</h1>
<p class="table-name">{{ $tableName }}</p>
<img src="{{ $qrCodeUrl }}" alt="QR Code" class="qr-code">
</body>
</html>