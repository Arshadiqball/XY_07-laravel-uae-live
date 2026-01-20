<?php

namespace App\Http\Controllers\Table;

use App\Events\OrderPlacement;
use App\Http\Controllers\Controller;
use App\Models\CartFood;
use App\Models\CartVehicle;
use App\Models\Commission;
use App\Models\FoodOrderComboItems;
use App\Models\OrderModel;
use App\Models\VendorModel;
use App\Models\OrderProductsModel;
use App\Models\OrdersDriveThrough;
use App\Models\UserTableBookings;
use App\Models\RestaurantTables;
use App\Models\User;
use App\Models\TempPaymentRef;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Mail\OrderReceiptMail;
use App\Mail\TableBookingReceiptMail;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;




class PaymentController extends Controller
{
    public function initiateSession($CustomerIdentifier='')
    {
        if(config('global.payment_gatway_mode')=='test'){
            $url = 'https://apitest.myfatoorah.com/v2/InitiateSession';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token_test'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
            ];
        }else{
            $url ='https://api.myfatoorah.com/v2/InitiateSession';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
            ];
        }
    
        
    
        $body = [
            'CustomerIdentifier' => (string)($CustomerIdentifier??time()),
            'SaveToken' => false
        ];
    
        try {
            $response = Http::withHeaders($headers)
                ->post($url, $body);
    
            if ($response->successful()) {
                $ret=$response->json();
                //printr($ret);
                if($ret['IsSuccess']){
                    if(isset($ret['Data'])){
                        return $ret['Data']['SessionId']??'';
                    }else{
                        return '';
                    }
                }else{
                    return '';
                }
            } else {
                printr($response->json());
                return '';
            }
        } catch (\Exception $e) {
           // printr($e->getMessage());
            return '';
        }
    }
    
    public function ExecutePayment(REQUEST $request)
    {
        
        Log::info($request->all());
        $pay_ref = new TempPaymentRef();
        $pay_ref->order_type = session()->get('order_type', '');
        $pay_ref->session_id = $request->session_id;
        $pay_ref->init_value = $request->init_value;
        $pay_ref->tip_type   = $request->tip_type;
        $pay_ref->tip_amount    = $request->tip_amount;
        $pay_ref->percentage    = $request->percentage;
        $pay_ref->service_fee   = $request->service_fee;
        $pay_ref->payment_mode  = $request->payment_mode;
        $pay_ref->store_id  = $request->store_id;
        $pay_ref->created_at = gmdate('Y-m-d H:i:s');
        $pay_ref->updated_at = gmdate('Y-m-d H:i:s');
        $pay_ref->device_cart_id = session()->get('device_cart_id')??'';
        $pay_ref->save();
        
        
        $orderAmount = $request->init_value;
        //echo $pay_ref->order_type ;
        if($pay_ref->order_type =='table'){
            $table= RestaurantTables::find($request->store_id);
            $st_id = $table->user_id;
        }else{
            $st_id = $request->store_id;;
        }
        
        $commission = Commission::where('vendor_id', $st_id??0)
            ->where('amount_from', '<=', $orderAmount)
            ->where(function ($query) use ($orderAmount) {
                $query->whereNull('amount_to') // Treat NULL as infinite
                ->orWhere('amount_to', '>=', $orderAmount);
            })
            ->first();
        $admin_commission = $vendor_commission=$gateway_commission=0;
        $price_after_gateway_commission_and_tip=0;
        if ($commission) {
            if ($commission->gateway_commission_type === 1) {
                // Percentage-based commission
                 $gateway_commission = ( ($orderAmount * $commission->gateway_commission_percentage) / 100  ) + $commission->gateway_extra_amount;
            } else {
                // Fixed commission
                $total_amount = $commission->gateway_commission_percentage + $commission->gateway_extra_amount;
                if($total_amount <= $orderAmount){
                    $gateway_commission = $total_amount;
                }else{
                    $gateway_commission = $orderAmount;
                }
            }
            
            $price_after_gateway_commission_and_tip = $orderAmount - $gateway_commission - $pay_ref->tip_amount;
            
            
            if ($commission->restorent_commission_type === 1) {
                // Percentage-based commission
                 $admin_commission = ( ($price_after_gateway_commission_and_tip * $commission->restorent_commission_value) / 100  ) ;
            } else {
                // Fixed commission
                    $total_amount = $commission->restorent_commission_value;
                if($total_amount <= $price_after_gateway_commission_and_tip){
                    $admin_commission = $total_amount;
                }else{
                    $admin_commission = $price_after_gateway_commission_and_tip;
                }
            }
            $vendor_commission = $orderAmount - ($admin_commission + $gateway_commission);
        }
        
        
        $store = User::find($st_id??0);
        if(config('global.payment_gatway_mode')=='test'){
            $url = 'https://apitest.myfatoorah.com/v2/ExecutePayment';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token_test'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
            ];
        }else{
            $url ='https://api.myfatoorah.com/v2/ExecutePayment';
        
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
            ];
        }
        $Suppliers=[];
//         if($store){
//             if($store->teller_id != ''){
//                 if ($vendor_commission > 0 && $store && $store->teller_id != '') {
//                   $invoice_value = number_format($pay_ref->init_value, 2, '.', '');
//     $Suppliers =  [
//         [
//             "SupplierCode" => $store->teller_id,
//              "ProposedShare" =>  $invoice_value,
//         "InvoiceShare" =>  $invoice_value
//         ]
//     ];
// }

//             }
//         }

        // if($store){
        //     if($store->teller_id != ''){
        //         $Suppliers =  [
        //             [
        //                 "SupplierCode"=>$store->teller_id,
        //                 "ProposedShare"=>$vendor_commission,
        //                 "InvoiceShare"=> $pay_ref->init_value
        //             ]
        //         ];
        //     }
        // }
        
   if($store && $store->teller_id != '') {
    // Format invoice value to 2 decimal places
    $invoice_value = number_format($pay_ref->init_value, 2, '.', '');
    
    // Format vendor commission (deposit) to 2 decimal places WITHOUT artificially reducing it
    $proposed_share = number_format($vendor_commission, 2, '.', '');
    
    // Now check if the proposed share is EXACTLY equal to the invoice value
    // If it is, reduce it very slightly to avoid the API validation error
    if ($proposed_share == $invoice_value) {
        // Reduce by one cent to avoid equality issue
        $proposed_share = number_format($invoice_value - 0.01, 2, '.', '');
    }
    
    $Suppliers = [
        [
            "SupplierCode" => $store->teller_id,
            "ProposedShare" => $proposed_share,
            "InvoiceShare" => $invoice_value
        ]
    ];
}
        
        $body = [
            'SessionId' => $request->session_id,
            'InvoiceValue' => $request->init_value,
            'CallBackUrl'=> route('pay.fat_payment_callback'),
            'UserDefinedField'=>$pay_ref->id."##".time(),
            'CustomerReference'=>$pay_ref->id,
            'CustomerName'=>session()->get('customer_name', ''),
            'CustomerMobile'=>session()->get('customer_phone', '')
        ];
         Log::info( $body);
        if($Suppliers){
            $body['Suppliers']=$Suppliers;
        }
         Log::info( $body);
        //printr($body);
        try {
            $response = Http::withHeaders($headers)
                ->post($url, $body);
            Log::info($response);
            if ($response->successful()) {
                $ret = $response->json();
                $pay_ref->gateway_inovice_id = $ret['Data']['InvoiceId'];
                $pay_ref->save();
                return response()->json([
                    'status' => 'success',
                    'data' => $ret,
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => $response->body(), // Detailed error response
                ]);
            }
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ]);
        }
    }
    
    public function GetPaymentStatus($payment_id='')
    {
        if(config('global.payment_gatway_mode')=='test'){
            $url = 'https://apitest.myfatoorah.com/v2/GetPaymentStatus';
             $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token_test'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
            ];
        }else{
            $url = 'https://api.myfatoorah.com/v2/GetPaymentStatus';
            $headers = [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer '.config('global.fatootah_auth_token'),
                'Cookie' => 'ApplicationGatewayAffinity=61939aeb6b7c5f38617144d210b01e24; ApplicationGatewayAffinityCORS=61939aeb6b7c5f38617144d210b01e24',
            ];
        }
    
        
    
        $body = [
            'Key' => (string)$payment_id,
            'KeyType' => "PaymentId"
        ];
    
        try {
            $response = Http::withHeaders($headers)
                ->post($url, $body);
            //printr($response->json()); exit;
            if ($response->successful()) {
                $ret=$response->json();
                if($ret['IsSuccess']){
                    if(isset($ret['Data'])){
                        if($ret['Data']['InvoiceStatus'] =="Paid"){
                            return  $ret['Data']['CustomerReference']??'';
                        }else{
                            return '';
                        }
                    }else{
                        return '';
                    }
                }else{
                    return '';
                }
            } else {
               // printr($response->json());

                return '';
            }
        } catch (\Exception $e) {
            printr($e->getMessage());
            return '';
        }
    }
    
    public function fat_payment_callback(REQUEST $request){
        
        $temp_id = $this->GetPaymentStatus($request->paymentId);
     
        if($temp_id){
            $ref_data = TempPaymentRef::find($temp_id);
            if($ref_data){
                $order_type  = $ref_data->order_type;
                DB::beginTransaction();
                $vat = "0.00";
    
                $device_cart_id = $ref_data->device_cart_id; 
                $o_data         = $this->get_cart_list($device_cart_id);
                $serviceFee             = $this->calculateCommission($request->store_id, $o_data['total']);
                $total          = number_format($o_data['total'] + $ref_data->service_fee, 2);
                
                $cartItems      = $o_data['list'];
                if(empty($cartItems)){
                    echo "no payment"; exit;
                }
    
                if($order_type == "table") {
                    $table = RestaurantTables::findOrFail($ref_data->store_id);
    
                    $order                 = new OrderModel();
                    $order->type           = 1;
                    $order->order_from     = 1;
                    $order->paid_type      = 0; // for full payment
                    $sub_total             = $total;
                    $order->total          = $total;
                    $order->vat            = $vat;
                    $order->grand_total    = $sub_total;
                    $order->tip_amount     = 0.00;
                    $order->status         = config('global.order_status_pending');
                    $order->created_at     = gmdate('Y-m-d H:i:s');
                    $order->booking_date = gmdate('Y-m-d H:i:s');
                    $order->store_id       = $table->user_id;
                    $order->restaurant_table_id = $ref_data->store_id;
    
                    $order->paid_type = 0; // for full payment
                    $order->tip_type = $ref_data->tip_type??0.00;
                    $order->payment_mode = $ref_data->payment_mode;
                    if($ref_data->tip_type != 0){
                        $order->tip_amount = $ref_data->tip_amount??0.00;
                        $order->tip_percentage = $ref_data->percentage;
                    }else{
                        $order->tip_amount = $ref_data->tip_amount??0.00;
                    }
                    $order_total = $total + $ref_data->tip_amount??0.00;
                    $order->grand_total = $order_total;
                    $order->total = $order_total;
    
                    $order->customer_name  = session()->get('customer_name', '');
                    $order->customer_phone = session()->get('customer_phone', '');
                    $order->special_request = session()->get('special_request', '');
                    /**
                     *
                     * Assuming payment done
                     */
                    $order->transaction_ref = $request->paymentId;
                    $order->payment_response_data = json_encode($request->all());
                    $order->save();
                    $orderId = $order->order_id;
                    //$order->invoice_id = config('global.order_prefix').$orderId.time();
                    $invoiceNumber = str_pad($orderId, 3, '0', STR_PAD_LEFT); 
                    $order->invoice_id = config('global.order_prefix') . $invoiceNumber;
                    $order->save();
    
                    foreach($cartItems as $cart) {
                        $orderedProduct = new OrderProductsModel();
                        $orderedProduct->order_id = $orderId;
                        $orderedProduct->product_id = $cart->product_id;
                        $orderedProduct->quantity = $cart->quantity;
                        $orderedProduct->price = $cart->product->sale_price;
                        $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                        $orderedProduct->notes = $cart->spl_note;
                        $orderedProduct->save();
    
                        if(!empty($cart->cart_combos)){
                            foreach($cart->cart_combos as $combo){
                                if(is_array($combo)){
                                    $combo = ( object)$combo;
                                }
                                $order_combo  = new FoodOrderComboItems();
                                $order_combo->order_id = $orderId;
                                $order_combo->order_product_id = $orderedProduct->id;
                                $order_combo->user_id  = 0;
                                $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                                $order_combo->food_product_item_id = $combo->food_product_item_id;
                                $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                                $order_combo->combo_quantity = $combo->combo_quantity;
                                $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                                $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                                $order_combo->created_at = gmdate('Y-m-d H:i:s');
                                $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                                $order_combo->save();
                            }
                        }
                    }
    
                } else if($order_type == "drive") {
                    
                    if(empty($cartItems)) {
                        return response()->json(['status' => 'error', 'message' => 'Cart is empty.']);
                    }
                    
                    $vehicle               = CartVehicle::where("device_cart_id", $device_cart_id)->firstOrFail();
                    $order                 = new OrderModel();
                    $order->type           = 1;
                    $order->order_from     = 2;
                    $order->paid_type      = 0; // for full payment
                    $order->tip_type = $ref_data->tip_type??0.00;
                    if($ref_data->tip_type != 0){
                        $order->tip_amount = $ref_data->tip_amount??0.00;
                        $order->tip_percentage = $ref_data->percentage;
                    }else{
                        $order->tip_amount = $ref_data->tip_amount??0.00;
                    }
                    $order_total = $total + $ref_data->tip_amount??0.00;
                    $sub_total             = $total;
                    $order->total          = $order_total;
                    $order->vat            = $vat;
                    $order->grand_total    = $order_total;
                    
                    //$order->tip_amount     = 0.00;
                    $order->status         = config('global.order_status_pending');
                    $order->created_at     = gmdate('Y-m-d H:i:s');
                    $order->booking_date = gmdate('Y-m-d H:i:s');
                    $order->store_id       = $ref_data->store_id;
                    $order->customer_name  = $vehicle->customer_name;
                    $order->customer_phone = $vehicle->customer_phone;
                    $order->special_request = $vehicle->special_request;
                    /**
                     *
                     * Assuming payment done
                     */
                    $order->transaction_ref = $request->paymentId;
                    $order->payment_response_data = json_encode($request->all());
                    $order->payment_mode = $ref_data->payment_mode;
                    $order->save();
                    $orderId = $order->order_id;
                    //$order->invoice_id = config('global.order_prefix').$orderId.time();
                    $invoiceNumber = str_pad($orderId, 3, '0', STR_PAD_LEFT); 
                    $order->invoice_id = config('global.order_prefix') . $invoiceNumber;
                    $order->save();
    
                    
                    foreach($cartItems as $cart) {
                        $orderedProduct = new OrderProductsModel();
                        $orderedProduct->order_id = $orderId;
                        $orderedProduct->product_id = $cart->product_id;
                        $orderedProduct->quantity = $cart->quantity;
                        $orderedProduct->price = $cart->product->sale_price;
                        $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                        $orderedProduct->notes = $cart->spl_note;
                        $orderedProduct->save();
    
                        if(!empty($cart->cart_combos)){
                            foreach($cart->cart_combos as $combo){
                                if(is_array($combo)){
                                    $combo = ( object)$combo;
                                }
                                $order_combo  = new FoodOrderComboItems();
                                $order_combo->order_id = $orderId;
                                $order_combo->order_product_id = $orderedProduct->id;
                                $order_combo->user_id  = 0;
                                $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                                $order_combo->food_product_item_id = $combo->food_product_item_id;
                                $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                                $order_combo->combo_quantity = $combo->combo_quantity;
                                $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                                $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                                $order_combo->created_at = gmdate('Y-m-d H:i:s');
                                $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                                $order_combo->save();
                            }
                        }
                    }
    
                    $vehicleOrder               = new OrdersDriveThrough();
                    $vehicleOrder->order_id     = $orderId;
                    $vehicleOrder->brand_id     = $vehicle->brand_id;
                    $vehicleOrder->country_id   = $vehicle->country_id;
                    //$vehicleOrder->state_id     = $vehicle->state_id;
                    $vehicleOrder->city_id      = $vehicle->city_id;
                    $vehicleOrder->category     = $vehicle->category;
                    $vehicleOrder->plate_number = $vehicle->plate_number;
                    $vehicleOrder->special_request = $vehicle->special_request;
                    $vehicleOrder->save();
                    //session()->forget('vehicle-details');
                    // CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
                    // CartVehicle::where(['device_cart_id'=>$device_cart_id])->delete();
                } else if($order_type == "walk-in"){
                    if(empty($cartItems)) {
                        return response()->json(['status' => 'error', 'message' => 'Cart is empty.']);
                    }
    
                    $order                 = new OrderModel();
                    $order->type           = 1;
                    $order->order_from     = 3;
                    $order->paid_type      = 0; // for full payment
                    $order->tip_type = $ref_data->tip_type??0.00;
                    if($ref_data->tip_type != 0){
                        $order->tip_amount = $ref_data->tip_amount??0.00;
                        $order->tip_percentage = $ref_data->percentage;
                    }else{
                        $order->tip_amount = $ref_data->tip_amount??0.00;
                    }
                    $order_total = $total + $ref_data->tip_amount??0.00;
                    $sub_total             = $total;
                    $order->total          = $order_total;
                    $order->vat            = $vat;
                    $order->grand_total    = $order_total;
                    //$order->tip_amount     = 0.00;
                    $order->status         = config('global.order_status_pending');
                    $order->created_at     = gmdate('Y-m-d H:i:s');
                    $order->booking_date = gmdate('Y-m-d H:i:s');
                    $order->store_id       = $ref_data->store_id;
                    $order->customer_name  = session()->get('customer_name', '');
                    $order->customer_phone = session()->get('customer_phone', '');
                    $order->special_request = session()->get('special_request', '');
                    /**
                     *
                     * Assuming payment done
                     */
                    $order->transaction_ref = $request->paymentId;
                    $order->payment_response_data = json_encode($request->all());
                    $order->payment_mode = $ref_data->payment_mode;
                    $order->save();
                    $orderId = $order->order_id;
                    //$order->invoice_id = config('global.order_prefix').$orderId.time();
                    $invoiceNumber = str_pad($orderId, 3, '0', STR_PAD_LEFT); 
                    $order->invoice_id = config('global.order_prefix') . $invoiceNumber;
                    $order->save();
    
    
                    foreach($cartItems as $cart) {
                        $orderedProduct = new OrderProductsModel();
                        $orderedProduct->order_id = $orderId;
                        $orderedProduct->product_id = $cart->product_id;
                        $orderedProduct->quantity = $cart->quantity;
                        $orderedProduct->price = $cart->product->sale_price;
                        $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                        $orderedProduct->notes = $cart->spl_note;
                        $orderedProduct->save();
    
                        if(!empty($cart->cart_combos)){
                            foreach($cart->cart_combos as $combo){
                                if(is_array($combo)){
                                    $combo = ( object)$combo;
                                }
                                $order_combo  = new FoodOrderComboItems();
                                $order_combo->order_id = $orderId;
                                $order_combo->order_product_id = $orderedProduct->id;
                                $order_combo->user_id  = 0;
                                $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                                $order_combo->food_product_item_id = $combo->food_product_item_id;
                                $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                                $order_combo->combo_quantity = $combo->combo_quantity;
                                $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                                $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                                $order_combo->created_at = gmdate('Y-m-d H:i:s');
                                $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                                $order_combo->save();
                            }
                        }
                    }
                    // CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
                    // session()->forget('customer_name');
                    // session()->forget('customer_phone');
                }
    
                $serviceFee             = $this->calculateCommission($order->store_id, $total);
                $order->application_fee = $serviceFee;
                $order->save();
    
               
                DB::commit();
              
    
    
                $productsOrdered = [];
                foreach ($order->products as $datavalue) {
                    $product = [
                        'product_id'    => $datavalue->product_id,
                        'total'         => $datavalue->total,
                        'notes'         => $datavalue->notes,
                        'name'          => $datavalue->product->product_name,
                        'quantity'      => $datavalue->quantity,
                        'price'         => number_format($datavalue->price,2)
                    ];
                    if(isset($datavalue->combo_items) && !empty($datavalue->combo_items)){
                        $combo_items = [];
                        foreach($datavalue->combo_items as $combo){
                            $combo_items[] = [
                                'product_name'    => $combo->product_item->product_name,
                                'quantity'        => $combo->combo_quantity,
                                'price'           => number_format($combo->combo_unit_price,2)
                            ];
                        }
                        $product['combo_items'] = $combo_items;
                    }
    
                    $productsOrdered[] = $product;
                }
    
                $notification_data = [
                    'type'              => $order_type,
                    'id'                => $order->order_id,
                    'invoice_id'        => $order->invoice_id,
                    'store_id'          => $order->store_id,
                    'name'              => $order->customer_name,
                    'phone'             => $order->customer_phone,
                    'created_at'        => web_date_in_timezone($order->created_at,'d-M-Y h:i A'),
                    'total'             => number_format($order->total,2),
                    'grand_total'       => number_format($order->grand_total, 2),
                    'service_charge'    => number_format($order->application_fee, 2)??'0.00',
                    'productsOrdered'   => $productsOrdered,
                    'tip_amount'        => number_format($order->tip_amount, 2)??'0.00',
                ];
    
                if ($order_type == 'table') {
                    $notification_data['table_name'] = $order->restaurantTable->name;
                } else if($order_type == 'drive') {
                    $notification_data['vehicle'] = [
                        'country' =>$order->drive->country->name,
                       // 'state'   =>$order->drive->state->name,
                        'city'     => $order->drive->city->name,
                        'brand'   => $order->drive->brand->name,
                        'plate_number' => $order->drive->plate_number,
                        'category' => $order->drive->category,
                    ];
                }
                
                    $order = OrderModel::where("invoice_id", $order->invoice_id)->firstOrFail();
        
                    $order->status = config('global.order_payment_completed');
                    $order->payment_response_data = json_encode($request->all());
                    $order->save();
                    exec("php " . base_path() . "/artisan food_send_status_nottification:seller " . $order->order_id . " & ");
                    exec("php " . base_path() . "/artisan admin:commission " . $order->order_id . " & ");
        
                
              
                session()->forget('order_id');
                session()->forget('order_total');
                session()->forget('cart');
                session()->forget('vehicle-details');
                
                //$device_cart_id = session()->get('device_cart_id')??'';
                CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
                CartVehicle::where(['device_cart_id'=>$device_cart_id])->delete();
                
                return redirect(route('pay.payment_completed',['order_id'=>$order->order_id]));
                $store = VendorModel::find($order->store_id);
                return view('table-order.payment.success', compact('order','store'));
            }
        }else{
             return view('table-order.payment.fatoorah_faild');

        }
    }
    
    public function payment_completed($order_id){
        $order = OrderModel::find($order_id);
        $store = VendorModel::find($order->store_id);
        return view('table-order.payment.success', compact('order','store'));
        
    }
    public function  payBill($id = null){

        $order_type     = session()->get('order_type', '');
        $order_id       = session()->get('order_id', '');
        $order          = '';
        $tip            = '0.00';
        $vehicle        = '';
        $device_cart_id = session()->get('device_cart_id')??'';
        $o_data         = $this->get_cart_list($device_cart_id);
        $table = RestaurantTables::find($id);
        if(!empty($table)){
            $serviceFee             = $this->calculateCommission($table->user_id, $o_data['total']);
        }else{
            $serviceFee             = $this->calculateCommission($id, $o_data['total']);
        }
        
        $subtotal_total    = number_format($o_data['total'] , 2);
        $order_total    = number_format($o_data['total'] + $serviceFee, 2);
        $tip            = number_format((($order_total*10)/100), 2);
        $table          = '';
        $cart           = $o_data['list'];


        if($order_type == "table") {
            /*$order       = OrderModel::with(['products' => function ($qr) {
                $qr->with(['combo_items','combo_items.product_item'])->select('order_products.*', 'product_name')->leftjoin('food_products', 'food_products.id', 'order_products.product_id');
            }])->where(['order_id'=>$order_id])->get()->first();
            $tip = number_format((($order->total*10)/100), 2);
            $order_total = number_format(floatval($order->total), 2);*/
            $table = RestaurantTables::findOrFail($id);
        } elseif($order_type == "drive") {


            $vehicle = CartVehicle::where("device_cart_id", $device_cart_id)->firstOrFail()->toArray();
            
        } else {

        }
        //printr($order->products->toArray()); exit;
        $session_id = $this->initiateSession($device_cart_id);
        
        return view('table-order.payment.pay-bill', compact('order_id', 'order_total', 'order', 'tip', 'order_type', 'vehicle', 'id', 'table', 'cart','serviceFee','subtotal_total','session_id'));
    }


    public function get_cart_list($device_cart_id=''){
        $o_data = [];
        $total = 0;
        $list = CartFood::with(['product','cart_combos','cart_combos.combo','cart_combos.combo.foodHeading','cart_combos.combo_item','cart_combos.combo_item.foodItem'])->where(['device_cart_id'=>$device_cart_id])->get();
        foreach($list as $k=>$item){


            $combo_total = 0;
            if(!empty($item->cart_combos)){
                foreach($item->cart_combos as $combo){

                    $combo_total = $combo_total + ( $combo->combo_quantity * $combo->combo_item->extra_price);
                }
            }
            $list[$k]->combo_total = $combo_total;
            $total += ($item->quantity * ($item->product->sale_price ?? $item->product->regular_price)) + $combo_total;
            $sb_total = $item->quantity * ($item->product->sale_price ?? $item->product->regular_price);
            $sb_total = $sb_total + $combo_total;
            $list[$k]->subtotal = (string) number_format($sb_total, 2, '.', '');
        }
        //printr($list->toArray());
        $o_data['total'] = $total;
        $o_data['cart_count'] = $list->count();
        $o_data['list'] = $list;
        //printr($list->toArray());
        return $o_data;
    }

    public function paymentInitiate(Request $request){
        try {
            $order_type  = session()->get('order_type', '');
            DB::beginTransaction();
            $vat = "0.00";

            $device_cart_id = session()->get('device_cart_id')??'';
            $o_data         = $this->get_cart_list($device_cart_id);
            $serviceFee             = $this->calculateCommission($request->store_id, $o_data['total']);
            $total          = number_format($o_data['total'] + $request->service_fee, 2);
            
            $cartItems      = $o_data['list'];


            if($order_type == "table") {
                $table = RestaurantTables::findOrFail($request->store_id);

                $order                 = new OrderModel();
                $order->type           = 1;
                $order->order_from     = 1;
                $order->paid_type      = 0; // for full payment
                $sub_total             = $total;
                $order->total          = $total;
                $order->vat            = $vat;
                $order->grand_total    = $sub_total;
                $order->tip_amount     = 0.00;
                $order->status         = config('global.order_status_pending');
                $order->created_at     = gmdate('Y-m-d H:i:s');
                $order->booking_date = gmdate('Y-m-d H:i:s');
                $order->store_id       = $table->user_id;
                $order->restaurant_table_id = $request->store_id;

                $order->paid_type = 0; // for full payment
                $order->tip_type = $request->tip_type??0.00;
                $order->payment_mode = $request->payment_mode;
                if($request->tip_type != 0){
                    $order->tip_amount = $request->tip_amount??0.00;
                    $order->tip_percentage = $request->percentage;
                }else{
                    $order->tip_amount = $request->tip_amount??0.00;
                }
                $order_total = $total + $request->tip_amount??0.00;
                $order->grand_total = $order_total;
                $order->total = $order_total;

                $order->customer_name  = session()->get('customer_name', '');
                $order->customer_phone = session()->get('customer_phone', '');
                $order->special_request = session()->get('special_request', '');
                /**
                 *
                 * Assuming payment done
                 */
                $order->transaction_ref = "TELR-".uniqid();
                $order->payment_response_data = "PENDING";
                $order->save();
                $orderId = $order->order_id;
                //$order->invoice_id = config('global.order_prefix').$orderId.time();
                $invoiceNumber = str_pad($orderId, 3, '0', STR_PAD_LEFT); 
                $order->invoice_id = config('global.order_prefix') . $invoiceNumber;
                $order->save();

                foreach($cartItems as $cart) {
                    $orderedProduct = new OrderProductsModel();
                    $orderedProduct->order_id = $orderId;
                    $orderedProduct->product_id = $cart->product_id;
                    $orderedProduct->quantity = $cart->quantity;
                    $orderedProduct->price = $cart->product->sale_price;
                    $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                    $orderedProduct->notes = $cart->spl_note;
                    $orderedProduct->save();

                    if(!empty($cart->cart_combos)){
                        foreach($cart->cart_combos as $combo){
                            if(is_array($combo)){
                                $combo = ( object)$combo;
                            }
                            $order_combo  = new FoodOrderComboItems();
                            $order_combo->order_id = $orderId;
                            $order_combo->order_product_id = $orderedProduct->id;
                            $order_combo->user_id  = 0;
                            $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                            $order_combo->food_product_item_id = $combo->food_product_item_id;
                            $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                            $order_combo->combo_quantity = $combo->combo_quantity;
                            $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                            $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                            $order_combo->created_at = gmdate('Y-m-d H:i:s');
                            $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                            $order_combo->save();
                        }
                    }
                }

            } else if($order_type == "drive") {

                if(empty($cartItems)) {
                    return response()->json(['status' => 'error', 'message' => 'Cart is empty.']);
                }
                

                $vehicle               = CartVehicle::where("device_cart_id", $device_cart_id)->firstOrFail();
                $order                 = new OrderModel();
                $order->type           = 1;
                $order->order_from     = 2;
                $order->paid_type      = 0; // for full payment
                $order->tip_type = $request->tip_type??0.00;
                if($request->tip_type != 0){
                    $order->tip_amount = $request->tip_amount??0.00;
                    $order->tip_percentage = $request->percentage;
                }else{
                    $order->tip_amount = $request->tip_amount??0.00;
                }
                $order_total = $total + $request->tip_amount??0.00;
                $sub_total             = $total;
                $order->total          = $order_total;
                $order->vat            = $vat;
                $order->grand_total    = $order_total;
                
                //$order->tip_amount     = 0.00;
                $order->status         = config('global.order_status_pending');
                $order->created_at     = gmdate('Y-m-d H:i:s');
                $order->booking_date = gmdate('Y-m-d H:i:s');
                $order->store_id       = $request->store_id;
                $order->customer_name  = $vehicle->customer_name;
                $order->customer_phone = $vehicle->customer_phone;
                $order->special_request = $vehicle->special_request;
                /**
                 *
                 * Assuming payment done
                 */
                $order->transaction_ref = "TELR-".uniqid();
                $order->payment_response_data = "PENDING";
                $order->payment_mode = $request->payment_mode;
                $order->save();
                $orderId = $order->order_id;
                //$order->invoice_id = config('global.order_prefix').$orderId.time();
                $invoiceNumber = str_pad($orderId, 3, '0', STR_PAD_LEFT); 
                $order->invoice_id = config('global.order_prefix') . $invoiceNumber;

                $order->save();


                foreach($cartItems as $cart) {
                    $orderedProduct = new OrderProductsModel();
                    $orderedProduct->order_id = $orderId;
                    $orderedProduct->product_id = $cart->product_id;
                    $orderedProduct->quantity = $cart->quantity;
                    $orderedProduct->price = $cart->product->sale_price;
                    $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                    $orderedProduct->notes = $cart->spl_note;
                    $orderedProduct->save();

                    if(!empty($cart->cart_combos)){
                        foreach($cart->cart_combos as $combo){
                            if(is_array($combo)){
                                $combo = ( object)$combo;
                            }
                            $order_combo  = new FoodOrderComboItems();
                            $order_combo->order_id = $orderId;
                            $order_combo->order_product_id = $orderedProduct->id;
                            $order_combo->user_id  = 0;
                            $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                            $order_combo->food_product_item_id = $combo->food_product_item_id;
                            $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                            $order_combo->combo_quantity = $combo->combo_quantity;
                            $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                            $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                            $order_combo->created_at = gmdate('Y-m-d H:i:s');
                            $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                            $order_combo->save();
                        }
                    }
                }

                $vehicleOrder               = new OrdersDriveThrough();
                $vehicleOrder->order_id     = $orderId;
                $vehicleOrder->brand_id     = $vehicle->brand_id;
                $vehicleOrder->country_id   = $vehicle->country_id;
                //$vehicleOrder->state_id     = $vehicle->state_id;
                $vehicleOrder->city_id      = $vehicle->city_id;
                $vehicleOrder->category     = $vehicle->category;
                $vehicleOrder->plate_number = $vehicle->plate_number;
                $vehicleOrder->special_request = $vehicle->special_request;
                $vehicleOrder->save();
                //session()->forget('vehicle-details');
                // CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
                // CartVehicle::where(['device_cart_id'=>$device_cart_id])->delete();
            } else if($order_type == "walk-in"){
                if(empty($cartItems)) {
                    return response()->json(['status' => 'error', 'message' => 'Cart is empty.']);
                }

                $order                 = new OrderModel();
                $order->type           = 1;
                $order->order_from     = 3;
                $order->paid_type      = 0; // for full payment
                $order->tip_type = $request->tip_type??0.00;
                if($request->tip_type != 0){
                    $order->tip_amount = $request->tip_amount??0.00;
                    $order->tip_percentage = $request->percentage;
                }else{
                    $order->tip_amount = $request->tip_amount??0.00;
                }
                $order_total = $total + $request->tip_amount??0.00;
                $sub_total             = $total;
                $order->total          = $order_total;
                $order->vat            = $vat;
                $order->grand_total    = $order_total;
                //$order->tip_amount     = 0.00;
                $order->status         = config('global.order_status_pending');
                $order->created_at     = gmdate('Y-m-d H:i:s');
                $order->booking_date = gmdate('Y-m-d H:i:s');
                $order->store_id       = $request->store_id;
                $order->customer_name  = session()->get('customer_name', '');
                $order->customer_phone = session()->get('customer_phone', '');
                $order->special_request = session()->get('special_request', '');
                /**
                 *
                 * Assuming payment done
                 */
                $order->transaction_ref = "TELR-".uniqid();
                $order->payment_response_data = "PENDING";
                $order->payment_mode = $request->payment_mode;
                $order->save();
                $orderId = $order->order_id;
                //$order->invoice_id = config('global.order_prefix').$orderId.time();
                $invoiceNumber = str_pad($orderId, 3, '0', STR_PAD_LEFT); 
                $order->invoice_id = config('global.order_prefix') . $invoiceNumber;
                $order->save();


                foreach($cartItems as $cart) {
                    $orderedProduct = new OrderProductsModel();
                    $orderedProduct->order_id = $orderId;
                    $orderedProduct->product_id = $cart->product_id;
                    $orderedProduct->quantity = $cart->quantity;
                    $orderedProduct->price = $cart->product->sale_price;
                    $orderedProduct->total = $cart->subtotal;//($orderedProduct->price * $cart->quantity);
                    $orderedProduct->notes = $cart->spl_note;
                    $orderedProduct->save();

                    if(!empty($cart->cart_combos)){
                        foreach($cart->cart_combos as $combo){
                            if(is_array($combo)){
                                $combo = ( object)$combo;
                            }
                            $order_combo  = new FoodOrderComboItems();
                            $order_combo->order_id = $orderId;
                            $order_combo->order_product_id = $orderedProduct->id;
                            $order_combo->user_id  = 0;
                            $order_combo->food_product_combo_id = $combo->food_product_combo_id;
                            $order_combo->food_product_item_id = $combo->food_product_item_id;
                            $order_combo->food_product_id = $combo->combo_item->food_product_id??$combo->combo_item['food_product_id'];
                            $order_combo->combo_quantity = $combo->combo_quantity;
                            $order_combo->combo_unit_price = $combo->combo_item->extra_price??$combo->combo_item['extra_price'];
                            $order_combo->combo_total_price = ( ($combo->combo_item->extra_price??$combo->combo_item['extra_price']) * $combo->combo_quantity );
                            $order_combo->created_at = gmdate('Y-m-d H:i:s');
                            $order_combo->updated_at = gmdate('Y-m-d H:i:s');
                            $order_combo->save();
                        }
                    }
                }
                // CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
                // session()->forget('customer_name');
                // session()->forget('customer_phone');
            }

            $serviceFee             = $this->calculateCommission($order->store_id, $total);
            $order->application_fee = $serviceFee;
            $order->save();

           
            DB::commit();
          


            $productsOrdered = [];
            foreach ($order->products as $datavalue) {
                $product = [
                    'product_id'    => $datavalue->product_id,
                    'total'         => $datavalue->total,
                    'notes'         => $datavalue->notes,
                    'name'          => $datavalue->product->product_name,
                    'quantity'      => $datavalue->quantity,
                    'price'         => number_format($datavalue->price,2)
                ];
                if(isset($datavalue->combo_items) && !empty($datavalue->combo_items)){
                    $combo_items = [];
                    foreach($datavalue->combo_items as $combo){
                        $combo_items[] = [
                            'product_name'    => $combo->product_item->product_name,
                            'quantity'        => $combo->combo_quantity,
                            'price'           => number_format($combo->combo_unit_price,2)
                        ];
                    }
                    $product['combo_items'] = $combo_items;
                }

                $productsOrdered[] = $product;
            }

            $notification_data = [
                'type'              => $order_type,
                'id'                => $order->order_id,
                'invoice_id'        => $order->invoice_id,
                'store_id'          => $order->store_id,
                'name'              => $order->customer_name,
                'phone'             => $order->customer_phone,
                'created_at'        => web_date_in_timezone($order->created_at,'d-M-Y h:i A'),
                'total'             => number_format($order->total,2),
                'grand_total'       => number_format($order->grand_total, 2),
                'service_charge'    => number_format($order->application_fee, 2)??'0.00',
                'productsOrdered'   => $productsOrdered,
                'tip_amount'        => number_format($order->tip_amount, 2)??'0.00',
            ];

            if ($order_type == 'table') {
                $notification_data['table_name'] = $order->restaurantTable->name;
            } else if($order_type == 'drive') {
                $notification_data['vehicle'] = [
                    'country' =>$order->drive->country->name,
                   // 'state'   =>$order->drive->state->name,
                    'city'     => $order->drive->city->name,
                    'brand'   => $order->drive->brand->name,
                    'plate_number' => $order->drive->plate_number,
                    'category' => $order->drive->category,
                ];
            }


           

            //event(new OrderPlacement($notification_data));
            $telrResponse = $this->initiateTelrPayment($order);

            if ($telrResponse['status'] === 'success') {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Payment initiated successfully',
                    'redirect_url' => $telrResponse['redirect_url']
                ]);
            } else {
                return response()->json(['status' => 'error', 'message' => 'Payment initiation failed']);
            }

            //return response()->json(['status' => 'success', 'message' => 'Payment initiated successfully', 'redirect_url' => route('pay.success', ['id'=>$order->invoice_id])]);
        }
        catch (Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => "Something went wrong"]);
        }
        catch(\Throwable $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => "Unable to initiate payment"], 403);
        }
    }

    private function initiateTelrPayment($order)
    {
        $url = env('TELR_API_URL');
        
        $store = User::find($order->store_id);
        $orderAmount = $order->grand_total;
        $commission = Commission::where('vendor_id', $order->store_id)
            ->where('amount_from', '<=', $orderAmount)
            ->where(function ($query) use ($orderAmount) {
                $query->whereNull('amount_to') // Treat NULL as infinite
                ->orWhere('amount_to', '>=', $orderAmount);
            })
            ->first();
       $split_type=$split_value='';
       if($commission){
           $split_type = ($commission->restorent_commission_type === 1)?'percentage':'flat';
           $split_value=$commission->restorent_commission_value??'';
       }
            
        $splits = [];
        if($store){
            if($store->teller_id  != ''){
                $splits = ['id'=>10];
            }
        }
        
        
        $data = [
            'ivp_method' => 'create',
            'ivp_store' => env('TELR_STORE_ID'),
            'ivp_authkey' => env('TELR_AUTH_KEY'),
            'ivp_desc' => 'Payment for Order ' . $order->invoice_id, 
            'ivp_cart' => (string) $order->invoice_id,
            'ivp_amount' => $order->total,
            'ivp_currency' => 'AED',
            'ivp_test' => '1',
            'return_auth' => route('pay.success', ['id' => $order->invoice_id]),
            'return_can' => route('pay.cancel', ['id' => $order->invoice_id]),
            'return_decl' => route('pay.cancel', ['id' => $order->invoice_id]),
            'split_id'=> $store->teller_id??0,
            "split_type"=>$split_type,
            'split_value'=> $split_value
        ];
        if(!empty($splits)){
           // $data['splits'] = $splits;
        }
        //printr($data); exit;
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($response === false) {
            return ['status' => 'error', 'message' => 'Curl request failed'];
        }

        $responseData = json_decode($response, true);
        
        if ($httpCode == 200 && isset($responseData['order']['url'])) {
            return [
                'status' => 'success',
                'redirect_url' => $responseData['order']['url']
            ];
        }

        return ['status' => 'error', 'message' => $responseData['error']['message'] ?? 'Payment initiation failed'];
    }

    


    public function calculateCommission($userId, $orderAmount)
    {
        
        $commission = Commission::where('vendor_id', $userId)
            ->where('amount_from', '<=', $orderAmount)
            ->where(function ($query) use ($orderAmount) {
                $query->whereNull('amount_to') // Treat NULL as infinite
                ->orWhere('amount_to', '>=', $orderAmount);
            })
            ->first();

        if ($commission) {
            if ($commission->commission_type === 1) {
                // Percentage-based commission
                return ($orderAmount * $commission->commission_value) / 100;
            } else {
                // Fixed commission
                return ($commission->commission_value <= $orderAmount)?$commission->commission_value:$orderAmount;
            }
        }

        return 0; // Default to 0 if no commission rule is found
    }


    public function paymentSuccess(Request $request, $id){
        //$order = OrderModel::where("invoice_id", $id)->firstOrFail();
        
        $order = OrderModel::where("invoice_id", $id)->firstOrFail();
        
            $order->status = config('global.order_payment_completed');
            $order->payment_response_data = json_encode($request->all());
            $order->save();
            exec("php " . base_path() . "/artisan food_send_status_nottification:seller " . $order->order_id . " & ");
            exec("php " . base_path() . "/artisan admin:commission " . $order->order_id . " & ");

        
      
        session()->forget('order_id');
        session()->forget('order_total');
        session()->forget('cart');
        session()->forget('vehicle-details');
        
        $device_cart_id = session()->get('device_cart_id')??'';
        CartFood::where(['device_cart_id'=>$device_cart_id])->delete();
        CartVehicle::where(['device_cart_id'=>$device_cart_id])->delete();
        $store = VendorModel::find($order->store_id);
        return view('table-order.payment.success', compact('order','store'));
    }
    public function paymentCancel(Request $request, $id)
    {
        $order = OrderModel::where("invoice_id", $id)->firstOrFail();
        return view('table-order.payment.cancel', compact('id','order'));
    }
    public function submitReview(Request $request)
    {
        $request->validate([
            'order_id' => 'required|exists:orders,order_id',
            'rating'   => 'required|numeric|min:1|max:5',
            'review'   => 'required|string|min:5'
        ]);

        
        $order = OrderModel::where('order_id', $request->order_id)->first();
        if (!$order) {
            return response()->json(['message' => 'Order not found.'], 404);
        }
        if ($order->store_rating != 0 && !empty($order->store_review)) {
            return response()->json(['message' => 'Review already submitted.']);
        }

        $order->store_rating = $request->rating;
        $order->store_review = $request->review;
        $order->save();

        return response()->json(['message' => 'Review submitted successfully.']);
    }

    public function sendReceipt(Request $request) {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
            'order_id' => 'required'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $order = OrderModel::foodProductsOnly()->with([
            'products.product',
            'products.combo_items',
            'products.combo_items.product_item',
            'customer',
            'store',
            'restaurantTable',
            'driver'
        ])
        ->where('order_id', $request->order_id)
        ->first();
    
        
        //$order = OrderModel::where("order_id", $request->order_id)->with('products', 'drive','customer', 'store', 'driver')->first();
      
    
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }
        $store = VendorModel::find($order->store_id);
        $lemail = strtolower($request->email);
        Mail::to($lemail)->send(new OrderReceiptMail($order,$store));
    
        return response()->json(['status' => 'success', 'message' => 'Receipt sent successfully']);
    }
    public function sendtableReceipt(Request $request) {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/',
            'order_id' => 'required'
        ]);
    
        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }
    
        
        $booking = UserTableBookings::where('invoice_id', $request->order_id)->with(['store','table_possition'])->first();

        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found'], 404);
        }
    
        
        Mail::to($request->email)->send(new TableBookingReceiptMail($booking));
    
        return response()->json(['status' => 'success', 'message' => 'Booking receipt sent successfully']);
    
    }
    public function downloadReceipt($order_id)
    {
        
       // $order = OrderModel::foodProductsOnly()->where("order_id", $order_id)->with('products', 'drive','store', 'driver')->first();
       $order = OrderModel::foodProductsOnly()->with([
            'products.product',
            'products.combo_items',
            'products.combo_items.product_item',
            'customer',
            'store',
            'restaurantTable',
            'driver'
        ])
        ->where('order_id', $order_id)
        ->first();
       
        if (!$order) {
            return response()->json(['status' => 'error', 'message' => 'Order not found'], 404);
        }
        $store = VendorModel::find($order->store_id);
        $logo = public_path('admin-assets/assets/img/tapgo.png');
        // $type = pathinfo($path, PATHINFO_EXTENSION);
        // $data = file_get_contents($path);
        // $logo = 'data:image/' . $type . ';base64,' . base64_encode($data);

        
        $pdf = PDF::loadView('emails.order.print', compact('order','logo','store'));
        
        return $pdf->download('Order_Receipt_'.$order->order_id.'.pdf');
    }
    public function downloadtableReceipt($order_id)
    {
        $booking = UserTableBookings::where('invoice_id', $order_id)->with(['store','table_possition'])->first();
      
        if (!$booking) {
            return response()->json(['status' => 'error', 'message' => 'Booking not found'], 404);
        }
       
        $logo = public_path('admin-assets/assets/img/tapgo.png');
        // $type = pathinfo($path, PATHINFO_EXTENSION);
        // $data = file_get_contents($path);
        // $logo = 'data:image/' . $type . ';base64,' . base64_encode($data);

        
        $pdf = PDF::loadView('emails.download_table_booking_receipt', compact('booking','logo'));
        
        return $pdf->download('Order_Receipt_'.$booking->invoice_id.'.pdf');
    }
}
