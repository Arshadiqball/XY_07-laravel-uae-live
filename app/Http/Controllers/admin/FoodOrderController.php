<?php

namespace App\Http\Controllers\admin;

use App\Models\User;
use App\Models\OrderModel;
use App\Models\UserAdress;
use Illuminate\Http\Request;
use App\Models\PaymentReport;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;

class FoodOrderController extends Controller
{
    public function index(Request $request)
    {
        //
    }
    public function details(Request $request, $id)
    {
        $page_heading = "Orders Details";

        $list = OrderModel::foodProductsOnly()
            ->with('products.product','products.combo_items','products.combo_items.product_item', 'customer', 'store', 'driver')
            ->where(['order_id' => $id])->get()->first();

        $shiping_address = \App\Models\UserAdress::get_address_details($list->address_id);
        $show_cancel = 0;
        $show_accept = 0;
        $show_reject = 0;
        $show_pending_payment = 0;
        $show_preparing_food = 0;
        $waiting_for_driver = 0;
        $show_dispatched = 0;
        $on_the_way = 0;
        $show_delivered = 0;
        $show_return = 0;

        if ($list->status == config('global.order_status_pending')) {
            $show_cancel = 1;
            $show_accept = 1;
            $show_reject = 1;
        } elseif ($list->status == config('global.order_status_accepted')) {
            $show_pending_payment = 1;
        } elseif ($list->status == config('global.order_payment_completed')) {
            $show_preparing_food = 1;
        } elseif ($list->status == config('global.order_status_ready_for_delivery')) {
            $waiting_for_driver = 1;
        } /*elseif ($list->status == config('global.order_status_driver_accepted')) {
            $show_dispatched = 1;
        } */ elseif ($list->status == config('global.order_status_dispatched')) {
            $on_the_way = 1;
        } elseif ($list->status == config('global.order_status_delivered')) {
            // $show_return = 1;
        }
        if ($list->request_deligate == OWN_DELIGATE_ID && $list->status == config('global.order_status_ready_for_delivery')) {
            $show_delivered = 1;
        }
        return view('admin.food_orders.details', compact('page_heading', 'list', 'show_cancel', 'shiping_address', 'show_accept', 'show_reject', 'show_pending_payment', 'show_preparing_food', 'waiting_for_driver', 'show_dispatched', 'on_the_way', 'show_delivered', 'show_return'));
    }

    public function change_status(Request $request)
    {
        $status = "0";
        $message = "Unknown Status";
        $errors = [];

        $rules = [
            'status_id' => 'required',
            'order_id' => 'required',
        ];

        if ($request->status_id == config('global.order_status_delivered')) {
            $rules['otp'] = 'required';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $order = OrderModel::foodProductsOnly()->with(['products'])->where(['order_id' => $request->order_id])->first();

            if (is_null($order)) {
                $status = "0";
                $message = "No order found";
            } else {
                DB::beginTransaction();
                try {
                    if ($request->status_id == config('global.order_status_accepted')) {
                        $res = $this->accept_order($order);
                    }
                    if ($request->status_id == config('global.order_status_rejected')) {
                        $res = $this->reject_order($order);
                    }
                    if ($request->status_id == config('global.order_status_ready_for_delivery')) {
                        $res = $this->preparing_order($order);
                    }
                    if ($request->status_id == config('global.order_status_delivered')) {
                        $res = $this->store_deliver_order($order, $request->otp);
                    }

                    $status = $res['status'];
                    $message = $res['message'];

                    DB::commit();
                } catch (\Throwable $th) {
                    DB::rollback();
                    $status = "0";
                    $message = "Transaction Faild: " . $th->getMessage();
                }
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message], 200);
    }

    public function accept_order($order)
    {
       /* if ($order->status != config('global.order_status_pending')) {
            $status = "0";
            $message = 'Order already processed';
        } else {*/

            $order->status = config('global.order_status_delivered');
            $order->booking_date = gmdate('Y-m-d H:i:s');

            $order->save();

            /*$order_prds_data = OrderProductsModel::where('order_id', $order->order_id)->get();

            foreach ($order_prds_data as $key => $val) {
                $val->order_status = config('global.order_status_accepted');
                $val->save();
            }*/

            /*$order->total_qty = $order_prds_data->count();
            $order->total_items_qty = $order_prds_data->sum('quantity');*/
           // $order->save();

            /*$payObj = PaymentReport::where('transaction_id', $order->invoice_id)->first();
            if (!is_null($payObj)) {
                $payObj->payment_status = 'I';
                $payObj->save();
            }*/
            //$users = User::find($payObj->user_id);
            //$wallet_amount_used = $payObj->wallet_amount_used;
            // if ($wallet_amount_used > 0) {
            //     if ($users) {
            //         $w_data = [
            //             'user_id' => $users->id,
            //             'wallet_amount' => $wallet_amount_used,
            //             'pay_type' => 'debited',
            //             'pay_method' => PAYMENT_TYPE_WALLET,
            //             'description' => 'Used for food cart checkout',
            //         ];
            //         if (wallet_history($w_data)) {
            //             $users->wallet_amount = $users->wallet_amount - $wallet_amount_used;
            //             $users->save();

            //             $order->status = config('global.order_payment_completed');
            //             $order->save();

            //             $report = PaymentReport::where(['transaction_id' => $order->invoice_id])->first();

            //             if (!is_null($report)) {
            //                 $report->payment_status = "A";
            //                 // $report->ref_id = $request->ref_id;
            //                 // $report->payment_response = json_encode($request->payment_response);
            //                 $report->updated_at = gmdate('Y-m-d H:i:s');
            //                 $report->save();
            //             }
            //         }
            //     }
            // }
            //sendStatusNotification($order->order_id);
            /*$paytab_input = array(
                    "profile_id"=>(string)config('global.paytab_profile_id')  ,
                    "tran_type"=> "capture",
                    "tran_class"=> "ecom",
                    "cart_id"=>$order->invoice_id,
                    "cart_currency"=> (string)config('global.default_currency_code'),
                    "cart_amount"=>$order->grand_total,
                    "cart_description"=> 'Order complete for '.$order->invoice_id,
                    "tran_ref"=>$order->transaction_ref
                );
                $resp = paytab_init($paytab_input);*/
                
            /*sendStatusNotification($order->order_id);
            if($order->scheduled_date == ""){
                exec("php ".base_path()."/artisan make_order:processing ".$order->order_id." > /dev/null 2>&1 & ");
            }*/


            $status = "1";
            $message = "Order Served Successfully";
        /*}*/

        return [
            'status' => $status,
            'message' => $message,
        ];
    }

    public function reject_order($order)
    {
        if ($order->status == config('global.order_status_pending')) {


            $item = $order;
            $item->status = config("global.order_status_rejected");
            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->save();

            $order_history =  new OrderStatusHistroy();
            $order_history->order_id  = $item->order_id;
            $order_history->order_status = $item->status;
            $order_history->created_at = gmdate('Y-m-d H:i:s');
            $order_history->updated_at = gmdate('Y-m-d H:i:s');
            $order_history->save();
            $status = "1";
            $message = "Order Rejected Successfully";
            sendStatusNotification($item->order_id);
        } else {
            $status = "0";
            $message = "You cant reject this order now";
        }

        return [
            'status' => $status,
            'message' => $message,
        ];
    }

    public function preparing_order($order)
    {
        $status = "0";

        if ($order->status == config('global.order_status_pending')) {
            $message = 'Please accept the order first';
        } elseif ($order->status == config('global.order_status_accepted')) {
            $message = 'Payment Pending, Please wait...';
        } elseif ($order->status != config('global.order_payment_completed')) {
            $message = 'Order already processed';
        } elseif ($order->status != config('global.order_payment_completed')) {
            $message = 'Order already processed';
        } else {
            $order->update([
                'status' => config('global.order_status_accepted'),
                'order_otp' => generate_otp(3),
            ]);

            $status = "1";
            $message = "Order Status changed Successfully";

            //sendStatusNotification($order->order_id);
            //sendDriverStatusNotification($order->order_id);
        }

        return [
            'status' => $status,
            'message' => $message,
        ];
    }

    public function store_deliver_order($order, $otp)
    {
        $status = "0";

        if ($order->request_deligate == OWN_DELIGATE_ID) {
            if ($order->status == config('global.order_status_ready_for_delivery')) {
                if ($order->order_otp == $otp) {
                    $item = $order;
                    $item->status = config("global.order_status_delivered");
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->delivery_date = gmdate('Y-m-d H:i:s');
                    $item->save();

                    $order_history =  new OrderStatusHistroy();
                    $order_history->order_id  = $item->order_id;
                    $order_history->order_status = $item->status;
                    $order_history->created_at = gmdate('Y-m-d H:i:s');
                    $order_history->updated_at = gmdate('Y-m-d H:i:s');
                    $order_history->save();
                    $status = "1";
                    $message = "Order Status Changed to Delivered.";

                    sendStatusNotification($item->order_id);
                    exec("php ".base_path()."/artisan create_charge:food ".$item->order_id." > /dev/null 2>&1 & ");  
                    exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & "); 
                    exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." food > /dev/null 2>&1 & ");
                } else {
                    $message = "invalid otp";
                }
            } else {
                $message = "You cant change status of this order now";
            }
        } else {
            $message = "Its not own pickup";
        }

        return [
            'status' => $status,
            'message' => $message,
        ];
    }
}
