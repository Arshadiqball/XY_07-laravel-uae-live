<?php

namespace App\Http\Controllers\vendor;

use App\Models\User;
use App\Models\OrderModel;
use App\Models\UserAdress;
use Illuminate\Http\Request;
use App\Models\PaymentReport;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use App\Models\UserTableBookings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use Stripe\Order;
use Illuminate\Support\Facades\Artisan;

class FoodOrderController extends Controller
{
    public function index(Request $request)
    {
        $vendor_id = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.order_status_pending') : null;

        $page_heading = "Table Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $list = OrderModel::foodProductsOnly()->with('customer')->where('store_id', $vendor_id);
        if (!is_null($statusType)) {
            $list = $list->where('status', $statusType);
        }

        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }
        if ($status != '') {
            $list = $list->where('status', $status);
        }
        $filter = $request->query('filter');
        switch ($filter) {
            case 'today':
                $list->whereDate('created_at', Carbon::today());
                break;

            case 'last7days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
                break;

            case 'last30days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()]);
                break;

            case 'last6months':
                $list->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()]);
                break;

            case 'lastyear':
                $list->whereBetween('created_at', [Carbon::now()->subYear(), Carbon::now()]);
                break;

            default:
                break; // No filter, show all orders
        }
        if($request->get('table')){
            $list = $list->where('restaurant_table_id', $request->get('table'));
        }
        $list = $list->where('order_from', 1);
        $list = $list->orderBy('order_id', 'desc')->paginate(10);
        return view('vendor.food_orders.list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }

    public function driveThrough(Request $request)
    {
        $vendor_id = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.order_status_pending') : null;

        $page_heading = "Drive Through Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $list = OrderModel::foodProductsOnly()->with('customer')->where('store_id', $vendor_id);
        if (!is_null($statusType)) {
            $list = $list->where('status', $statusType);
        }

        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }
        if ($status != '') {
            $list = $list->where('status', $status);
        }

        $filter = $request->query('filter');
        switch ($filter) {
            case 'today':
                $list->whereDate('created_at', Carbon::today());
                break;

            case 'last7days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
                break;

            case 'last30days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()]);
                break;

            case 'last6months':
                $list->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()]);
                break;

            case 'lastyear':
                $list->whereBetween('created_at', [Carbon::now()->subYear(), Carbon::now()]);
                break;

            default:
                break; // No filter, show all orders
        }
        $list = $list->where('order_from', 2);

        $list = $list->orderBy('order_id', 'desc')->paginate(10);
        return view('vendor.food_orders.drive-through', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }

    public function walkIn(Request $request)
    {
        $vendor_id = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.order_status_pending') : null;

        $page_heading = "Walk-in Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $list = OrderModel::foodProductsOnly()->with('customer')->where('store_id', $vendor_id);
        if (!is_null($statusType)) {
            $list = $list->where('status', $statusType);
        }

        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }
        if ($status != '') {
            $list = $list->where('status', $status);
        }
        $filter = $request->query('filter');
        switch ($filter) {
            case 'today':
                $list->whereDate('created_at', Carbon::today());
                break;

            case 'last7days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
                break;

            case 'last30days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()]);
                break;

            case 'last6months':
                $list->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()]);
                break;

            case 'lastyear':
                $list->whereBetween('created_at', [Carbon::now()->subYear(), Carbon::now()]);
                break;

            default:
                break; // No filter, show all orders
        }

        $list = $list->where('order_from', 3);

        $list = $list->orderBy('order_id', 'desc')->paginate(10);
        return view('vendor.food_orders.walk-in', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }


    public function details(Request $request, $id)
    {
        $vendor_id = auth()->user()->id;

        $page_heading = "Orders Details";

        $list = OrderModel::foodProductsOnly()
            ->where('store_id', $vendor_id)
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
        return view('vendor.food_orders.details', compact('page_heading', 'list', 'show_cancel', 'shiping_address', 'show_accept', 'show_reject', 'show_pending_payment', 'show_preparing_food', 'waiting_for_driver', 'show_dispatched', 'on_the_way', 'show_delivered', 'show_return'));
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
        /*if ($order->status != config('global.order_status_pending')) {
            $status = "0";
            $message = 'Order already processed';
        } else {*/

            $order->status = config('global.order_status_delivered');
            $order->booking_date = gmdate('Y-m-d H:i:s');

            $order->save();
            //Artisan::call('food_send_status_nottification:seller ' . $order->order_id);
            exec("php " . base_path() . "/artisan food_send_status_nottification:seller " . $order->order_id . " > /dev/null 2>&1 & ");
            //sendStatusNotification($order->order_id);

            /*$order_prds_data = OrderProductsModel::where('order_id', $order->order_id)->get();

            foreach ($order_prds_data as $key => $val) {
                $val->order_status = config('global.order_payment_completed');
                $val->save();
            }

            $order->total_qty = $order_prds_data->count();
            $order->total_items_qty = $order_prds_data->sum('quantity');
            $order->save();

            $payObj = PaymentReport::where('transaction_id', $order->invoice_id)->first();
            if (!is_null($payObj)) {
                $payObj->payment_status = 'I';
                $payObj->save();
            }
            $users = User::find($payObj->user_id);
            $wallet_amount_used = $payObj->wallet_amount_used;*/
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
            
           /* $paytab_input = array(
                    "profile_id"=>(string)config('global.paytab_profile_id')  ,
                    "tran_type"=> "capture",
                    "tran_class"=> "ecom",
                    "cart_id"=>$order->invoice_id,
                    "cart_currency"=> (string)config('global.default_currency_code'),
                    "cart_amount"=>$order->grand_total,
                    "cart_description"=> 'Order complete for '.$order->invoice_id,
                    "tran_ref"=>$order->transaction_ref
                );
                $resp = paytab_init($paytab_input);
                
            sendStatusNotification($order->order_id);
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
            $users = User::find($item->store_id);
             $users->consicutive_reject_counter= $users->consicutive_reject_counter+1;
             $users->save();
             
             if($users->consicutive_reject_counter == config('global.order_reject_count')){
                //  $users->user_access_token = '';
                //  $users->user_device_token = '';
                //  $users->active = 0;
                $users->hide_profile = 1;
                 $users->save();
             }
             if($item->payment_mode == PAYMENT_TYPE_WALLET){
                 $wallet_amount_used = $item->grand_total;
                if ($wallet_amount_used > 0) {
                    $users = User::find($item->user_id);
                    if ($users) {
                        $w_data = [
                            'user_id' => $users->id,
                            'wallet_amount' => $wallet_amount_used,
                            'pay_type' => 'credit',
                            'description' => 'Refund for the order #'.$item->invoice_id,
                        ];
                        if (wallet_history($w_data)) {
                            $users->wallet_amount = $users->wallet_amount + $wallet_amount_used;
                            $users->save();
                        }
                    }
                }
             }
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
                'status' => config('global.order_status_ready_for_delivery'),
                'order_otp' => generate_otp(3),
            ]);

            $status = "1";
            $message = "Order Status changed Successfully";
            exec("php ".base_path()."/artisan assign_driver:order ".$order->order_id." food > /dev/null 2>&1 & ");  

            sendStatusNotification($order->order_id);
            sendDriverStatusNotification($order->order_id);
        }

        return [
            'status' => $status,
            'message' => $message,
        ];
    }

    public function order_reviewsold(Request $request)
    {
        
       
        
        $page_heading = "Orders Reviews";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $vendor_id = auth()->user()->id;
        $list = OrderModel::with('customer','store','driver')->where('store_id', $vendor_id);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }
        $list=$list->where('driver_review','!=',NULL)->orwhere('store_review','!=',NULL);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }
        $list = $list->orderBy('order_id', 'desc')->paginate(10);

        //$type_food = OrderModel::FoodOrderCode;
        return view('vendor.food_orders.order_review_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }

    public function order_reviews(Request $request)
    {
        $page_heading = "Orders Reviews";

        $order_id = $request->get('order_id', '');
        $name = $request->get('name', '');
        $customer = $request->get('customer', '');
        $from = $request->filled('from') ? date('Y-m-d', strtotime($request->get('from'))) : '';
        $to = $request->filled('to') ? date('Y-m-d', strtotime($request->get('to'))) : '';
        $vendor = $request->get('vendor');
        $vendor_name = $request->get('vendor_name', '');
        $vendor_id = auth()->user()->id;

        $list = OrderModel::with(['customer', 'store', 'driver'])
            ->where('store_id', $vendor_id)
            ->where(function($query) {
                $query->whereNotNull('driver_review')
                    ->orWhereNotNull('store_review');
            });

        if ($from) {
            $list->whereDate('created_at', '>=', $from);
        }

        if ($to) {
            $list->whereDate('created_at', '<=', $to);
        }

        if ($order_id) {
            $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }

        $list = $list->orderBy('order_id', 'desc')->paginate(10);

        return view('vendor.food_orders.order_review_list', compact(
            'page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'
        ));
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
                    exec("php " . base_path() . "/artisan food_send_status_nottification:seller " . $order->order_id . " & ");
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

    public function table_bookings(Request $request)
    {
        $vendor_id = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.order_status_pending') : null;

        $page_heading = "Table Bookings";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $list = UserTableBookings::with(['user','table_possition'])->where('store_id', $vendor_id);
        if (!is_null($statusType)) {
            $list = $list->where('booking_status', $statusType);
        }

        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', 'ilike', '%' . $order_id . '%');
        }
        if ($status != '') {
            $list = $list->where('booking_status', $status);
        }

        $filter = $request->query('filter');
        switch ($filter) {
            case 'today':
                $list->whereDate('created_at', Carbon::today());
                break;

            case 'last7days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
                break;

            case 'last30days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()]);
                break;

            case 'last6months':
                $list->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()]);
                break;

            case 'lastyear':
                $list->whereBetween('created_at', [Carbon::now()->subYear(), Carbon::now()]);
                break;

            default:
                break; // No filter, show all orders
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('vendor.food_orders.table_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    
    public function accept_table_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            
            'booking_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id =  auth()->user()->id;
            $order = UserTableBookings::where(['id'=>$request->booking_id,'store_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->booking_status == config('global.table_booking_status_pending')){
                    $item = UserTableBookings::find($request->booking_id);
                    $item->booking_status = config('global.table_booking_status_accepted');
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                    $status = "1";
                    $message = "Booking accepted successfully";
                    exec("php " . base_path() . "/artisan table_booking:user " . $item->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan table_booking:store " . $item->id . " > /dev/null 2>&1 & ");
                }else{
                    $message = "you cant change the status now";
                }
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }
    public function reject_table_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'booking_id'   => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id =  auth()->user()->id;
            $order = UserTableBookings::where(['id'=>$request->booking_id,'store_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->booking_status == config('global.table_booking_status_pending')){
                    $item = UserTableBookings::find($request->booking_id);
                    $item->booking_status = config('global.table_booking_status_rejected');
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                    $status = "1";
                    $message = "Booking rejected successfully";
                    exec("php " . base_path() . "/artisan table_booking:user " . $item->id . " > /dev/null 2>&1 & ");
                    exec("php " . base_path() . "/artisan table_booking:store " . $item->id . " > /dev/null 2>&1 & ");
                }else{
                    $message = "you cant change the status now";
                }
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }

    public function complete_table_booking(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];
        $validator = Validator::make($request->all(), [
            'booking_id'   => 'required',
            'otp'          => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $user_id =  auth()->user()->id;
            $order = UserTableBookings::where(['id'=>$request->booking_id,'store_id'=>$user_id])->get();
            if($order->count() > 0){
                $order = $order->first();
                if($order->booking_otp == $request->otp){
                    if($order->booking_status == config('global.table_booking_status_accepted')){
                        $item = UserTableBookings::find($request->booking_id);
                        $item->booking_status = config('global.table_booking_status_completed');
                        $item->updated_at = gmdate('Y-m-d H:i:s');
                        $item->completed_on = gmdate('Y-m-d H:i:s');
                        $item->save();
                        $status = "1";
                        $message = "Booking completed successfully";
                        exec("php " . base_path() . "/artisan table_booking:user " . $item->id . " > /dev/null 2>&1 & ");
                        exec("php " . base_path() . "/artisan table_booking:store " . $item->id . " > /dev/null 2>&1 & ");
                    }else{
                        $message = "you cant change the status now";
                    }
                }else{
                    $message = "invalid otp provided";
                }
            }else{
                $message = "Invalid order";
            }
        }

        return response()->json(['status' => (string)$status, 'message' => $message, 'errors' => (object)$errors, 'oData' => (object)$o_data]);
    }


    public function getOrderDetails($order_id)
    {
        try {
           // $order = OrderModel::with('products', 'products.product_attribute_list','products.product_variation_list','products.product_variation_list.product_variation_attribute_value','products.product_variation_list.product_variation_attribute', 'products.product_attribute_list.product', 'customer', 'store', 'driver')->where(['order_id' => $order_id])->get()->first();
           // $order = OrderModel::where('order_id', $order_id)->first();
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
                'id'                => $order->order_id,
                'invoice_id'        => $order->invoice_id,
                'store_id'          => $order->store_id,
                'name'              => $order->customer_name,
                'phone'             => $order->customer_phone,
                'special_request'             => $order->special_request,
                'created_at'        => web_date_in_timezone($order->created_at,'d-M-Y h:i A'),
                'total'             => number_format($order->total,2),
                'grand_total'       => number_format($order->grand_total, 2),
                'service_charge'    => number_format($order->application_fee, 2)??'0.00',
                'productsOrdered'   => $productsOrdered,
                'tip_amount'        => number_format($order->tip_amount, 2)??'0.00',
            ];

            if ($order->order_from == 1) {
                $notification_data['table_name'] = $order->restaurantTable->name;
            } else if($order->order_from == 2) {
                $notification_data['vehicle'] = [
                    'country' =>$order->drive->country->name,
                    //'state'   =>$order->drive->state->name,
                    'city'     => $order->drive->city->name,
                    'brand'   => $order->drive->brand->name,
                    'plate_number' => $order->drive->plate_number,
                    'category' => $order->drive->category,
                ];
            }
            return response()->json([
                'status'  => 'success',
                'message' => 'Order received',
                'order'   => $notification_data
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
