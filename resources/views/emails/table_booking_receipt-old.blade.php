<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Table Booking Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #324ba6;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }
        .header {
            background-color: #fff;
            text-align: center;
            padding: 15px;
            font-size: 22px;
            font-weight: bold;
            border-bottom: 1px solid #ddd;
        }
        .header img {
            max-width: 150px;
            display: block;
            margin: 0 auto 10px;
        }
        .header h3 {
            margin: 0;
            color: #324ba6;
        }
        .details-table, .summary-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .details-table th, .details-table td,
        .summary-table th, .summary-table td {
            border: 1px solid #ddd;
            padding: 10px;
            text-align: left;
        }
        .details-table th {
            background-color: #f8f8f8;
        }
        .footer {
            text-align: center;
            font-size: 14px;
            color: #555;
            padding: 10px;
            border-top: 1px solid #ddd;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <img src="{{ asset('admin-assets/assets/img/tapgo.png') }}" alt="Company Logo">
            <h3>Table Booking Confirmation</h3>
        </div>
        <a href="{{ route('download.tablereceipt', $booking->invoice_id) }}" style="background-color: #324ba6; color: #fff; padding: 8px 14px; margin-bottom: 10px; border-radius: 5px; display: inline-block; margin-left: auto; float: right; text-decoration: none; font-size: 14px;">Download</a>
        <table class="details-table">
            <thead>
                <tr><th colspan="2">Store Details</th></tr>
            </thead>
            <tbody>
                <tr>
                    <th>Store Name</th>
                    <td>{{ $booking->store->name ?? 'N/A' }}</td>
                </tr>
               
            </tbody>
        </table>

        <table class="details-table">
            <thead>
                <tr><th colspan="2">Customer Details</th></tr>
            </thead>
            <tbody>
                <tr>
                    <th>Booking ID</th>
                    <td>{{ $booking->invoice_id }}</td>
                </tr>
                <tr>
                    <th>Name</th>
                    <td>{{ $booking->customer_name }}</td>
                </tr>
                <tr>
                    <th>Email</th>
                    <td>{{ $booking->customer_email }}</td>
                </tr>
                <tr>
                    <th>Phone</th>
                    <td>{{ $booking->customer_phone }}</td>
                </tr>
                <tr>
                    <th>Booking Date</th>
                    <td>{{ date('d-M-Y', strtotime($booking->booking_date)) }}</td>
                </tr>
                <tr>
                    <th>Time Slot</th>
                    <td>{{ $booking->booking_from }} - {{ $booking->booking_to }}</td>
                </tr>
                <tr>
                    <th>No. of Persons</th>
                    <td>{{ $booking->no_of_persons }}</td>
                </tr>
              
                <tr>
                    <th>Booking Status</th>
                    <td style="color: green;">Confirmed</td>
                </tr>
            </tbody>
        </table>

       

        <div style="text-align: center; font-size: 16px; margin-top: 10px;">
            <p>Thank you for your booking!</p>
        </div>

        <div class="footer">
            &copy; {{ date('Y') }} {{ config('app.name') }} | All Rights Reserved
        </div>
    </div>
</body>
</html>
