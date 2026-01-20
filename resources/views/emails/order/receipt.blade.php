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
                <img src="{{ asset('') }}admin-assets/assets/img/tapgo.png" alt="Company Logo" style="max-width: 150px; display: block; margin: 0 auto 10px;">
                <h3 style="margin:0; color: #324ba6;">Thanks For Your Order.</h3>
            </div>

            <div style=" padding: 20px; color: #000;">
                <a href="{{ route('download.receipt', $order->order_id) }}" style="background-color: #324ba6; color: #fff; padding: 8px 14px; margin-bottom: 10px; border-radius: 5px; display: inline-block; margin-left: auto; float: right; text-decoration: none; font-size: 14px;">Download</a>


                <table style="border-collapse: collapse; margin-bottom: 15px; white-space: pre-line; line-height: normal; width: 600px; max-width: 100%;">
                    <thead>
                        <th colspan="12" style="background-color: #324ba6; color: #fff; text-align: left; padding: 10px;"><h3 style="margin: 0;">Store Details</h3></th>
                    </thead>
                    <tbody>
                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Store</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial; width: 75%;">{{ $store->name }}</td>
                        </tr>
                       
                      
                      

                       
                    </tbody>
                </table>

                <table style="border-collapse: collapse; margin-bottom: 15px; white-space: pre-line; line-height: normal; width: 600px; max-width: 100%;">
                    <thead>
                        <th colspan="12" style="background-color: #324ba6; color: #fff; text-align: left; padding: 10px;"><h3 style="margin: 0;">Customer Details</h3></th>
                    </thead>
                    <tbody>
                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Invoice ID</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial; width: 75%;">{{ $order->invoice_id }}</td>
                        </tr>
                        @if($order->order_from == 2 and $order->drive)
                            <tr>
                                <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Vehicle</th>
                                <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">
                                    {{ $order->drive->brand->name }}, {{ $order->drive->category }} - {{ $order->drive->plate_number }}
                                </td>
                            </tr>
                            <tr>
                                <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Country</th>
                                <td style="padding: 12px; text-align: left; border: 1px solid #ddd; width: 75%;">{{ $order->drive->country->name }}</td>
                            </tr>
                        @endif
                        @if($order->order_from == 1 )
                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd;">Table Name</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial;">
                                {{ $order->restaurantTable->name }}
                            </td>
                        </tr>
                        @endif

                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Name</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial; width: 75%;">{{ $order->customer_name }}</td>
                        </tr>
                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Phone</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial; width: 75%;">{{ $order->customer_phone }}</td>
                        </tr>
                        <tr>
                            <th style="background-color: #f8f8f8; font-weight: bold; width: 40%; padding: 10px; text-align: left; border: 1px solid #ddd; width: 25%;">Date</th>
                            <td style="padding: 12px; text-align: left; border: 1px solid #ddd; white-space: initial; width: 75%;">{{web_date_in_timezone($order->created_at,'d-M-Y h:i A')}}</td>
                        </tr>
                      

                       
                    </tbody>
                </table>

              

                <table style="border-collapse: collapse; margin-bottom: 15px; overflow-wrap: anywhere; line-height: normal; width: 600px; max-width: 100%;">
                    <thead>
                        <th colspan="12" style="background-color: #324ba6; color: #fff; text-align: left; padding: 10px;"><h3 style="margin: 0;">Order Summary</h3></th>
                    </thead>
                    <tbody>
                        <tr>
                            <th style="width: 25%; background-color: #f8f8f8; padding: 12px; border: 1px solid #ddd; text-align: left;">Dish</th>
                            <th style="width: 25%; background-color: #f8f8f8; padding: 12px; border: 1px solid #ddd; text-align: left;">Quantity</th>
                            <th style="width: 25%; background-color: #f8f8f8; padding: 12px; border: 1px solid #ddd; text-align: left;">Unit Price</th>
                            <th style="width: 25%; background-color: #f8f8f8; padding: 12px; border: 1px solid #ddd; text-align: left;">Total</th>
                        </tr>
                        @foreach($order->products as $product)
                        <tr>
                            <td style="width: 25%;  padding: 12px; text-align: left; border: 1px solid #ddd;">{{ $product->product->product_name }}</td>
                            <td style="width: 25%;  padding: 12px; text-align: left; border: 1px solid #ddd;">{{ $product->quantity }}</td>
                            <td style="width: 25%;  padding: 12px; text-align: left; border: 1px solid #ddd;">AED {{ number_format($product->price, 2) }}</td>
                            <td style="width: 25%;  padding: 12px; text-align: left; border: 1px solid #ddd;">AED {{ number_format($product->total, 2) }}</td>
                        </tr>
                        @if(isset($product->combo_items) && !empty($product->combo_items))
                            @foreach($product->combo_items as $combo)
                                <tr>
                                    <td style="width: 25%; padding: 12px; text-align: left; border: 1px solid #ddd; padding-left: 20px;">
                                        <strong>Add-on: </strong> {{ $combo->product_item->product_name ?? '' }}
                                    </td>
                                    <td style="width: 25%; padding: 12px; text-align: left; border: 1px solid #ddd;">
                                        {{ $combo->combo_quantity }}
                                    </td>
                                    <td colspan="6" style="width: 50%; padding: 12px; text-align: left; border: 1px solid #ddd;">
                                        AED {{ number_format($combo->combo_unit_price, 2) }}
                                    </td>
                                    
                                </tr>
                            @endforeach
                        @endif
                        @endforeach
                    </tbody>
                </table>

                <div style="text-align: right; font-size: 16px; margin-top: 10px;">
                    <p>Service Fee: AED {{ number_format($order->application_fee, 2) }}</p>
                    <p>Waiter Tip: AED {{ number_format($order->tip_amount, 2) }}</p>
                    <p>Subtotal: AED {{ number_format($order->total, 2) }}</p>
                    <p style="font-weight: bold; color: #324ba6;">Grand Total: AED {{ number_format($order->grand_total, 2) }}</p>
                </div>
                @if(!empty($order->special_request))
                <div style="margin-top: 20px; padding: 12px; border: 1px solid #FFFACD; background-color: #FFFACD; color: #000; border-radius: 5px;">
                    <strong>Special Request:</strong> 
                    <p style="margin: 5px 0 0; white-space: pre-wrap; word-break: break-word;">{{ $order->special_request }}</p>
                </div>
                @endif

                <!-- <p>Thank you for your order!</p> -->
            </div>

            <div style="text-align: center; font-size: 14px; color: #555; padding: 10px; border-top: 1px solid #ddd;">
                &copy; {{ date('Y') }} {{ config('app.name') }} | All Rights Reserved
            </div>
        </div>
    </body>
</html>