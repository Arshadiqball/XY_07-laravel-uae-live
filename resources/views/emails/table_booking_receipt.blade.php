<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1" />
        <title>Order Receipt</title>
        <style>
        
            
        </style>
    </head>
<body style="font-family: Arial, sans-serif; background-color: #324ba6;  margin: 0; padding: 0; background: #324ba6;">
        <div style="overflow: hidden; max-width: 600px; margin: 20px auto; background: #fff; border-radius: 8px; box-shadow: 0px 0px 10px rgba(0, 0, 0, 0.1);">
            <div class="header" style="background-color: #fff; color: #000; text-align: center; padding: 15px; font-size: 22px; font-weight: bold; border-radius: 8px 8px 0 0; border-bottom: 1px solid #ddd;">
                <img src="{{ asset('') }}admin-assets/assets/img/tapgo.png"  style="max-width: 150px; display: block; margin: 0 auto 10px;">
                <h3 style="margin:0; color: #324ba6;">Table Booking Confirmation</h3>
            </div>

            <div style=" padding: 20px; color: #000;">
                <a href="{{ route('download.tablereceipt', $booking->invoice_id) }}" style="background-color: #324ba6; color: #fff; padding: 8px 14px; margin-bottom: 10px; border-radius: 5px; display: inline-block; margin-left: auto; float: right; text-decoration: none; font-size: 14px;">Download</a>


                <table style="border-collapse: collapse; margin-bottom: 15px; white-space: pre-line; line-height: normal; width: 600px; max-width: 100%;">
                    <thead>
                        <th colspan="12" style="background-color: #324ba6; color: #fff; text-align: left; padding: 10px;"><h3 style="margin: 0;">Store Details</h3></th>
                    </thead>
                    <tbody>
                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Store</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial; width: 75%;">{{ $booking->store->name ?? 'N/A' }}</td>
                        </tr>
                       
                      
                      

                       
                    </tbody>
                </table>

                <table style="border-collapse: collapse; margin-bottom: 15px; white-space: pre-line; line-height: normal; width: 600px; max-width: 100%;">
                    <thead>
                        <th colspan="12" style="background-color: #324ba6; color: #fff; text-align: left; padding: 10px;"><h3 style="margin: 0;">Customer Details</h3></th>
                    </thead>
                    <tbody>
                        <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Booking ID</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $booking->invoice_id }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Name</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $booking->customer_name }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Email</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $booking->customer_email }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Phone</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $booking->customer_phone }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Booking Date</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ date('d-M-Y', strtotime($booking->booking_date)) }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Time Slot</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $booking->booking_from }} - {{ $booking->booking_to }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">No. of Persons</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $booking->no_of_persons }}</td>
                </tr>
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Position</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{$booking->table_possition->position_name??'Not Available'}}</td>
                </tr>
              
                <tr>
                    <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Booking Status</th>
                    <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%; color: green;">Confirmed</td>
                </tr>
                      

                       
                    </tbody>
                </table>


                <div style="text-align: center; font-size: 16px; margin-top: 40px;">
                    <p>Thank you for your booking!</p>
                </div>
            </div>

            <div style="text-align: center; font-size: 14px; color: #555; padding: 10px; border-top: 1px solid #ddd;">
                &copy; {{ date('Y') }} {{ config('app.name') }} | All Rights Reserved
            </div>
        </div>
    </body>
</html>