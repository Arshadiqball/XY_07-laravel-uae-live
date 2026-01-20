<?php

namespace App\Http\Controllers\vendor;

use App\Models\OrderModel;
use Illuminate\Http\Request;
use App\Exports\ExportReports;
use App\Models\WholesaleOrder;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use App\Models\WholesaleOrderItem;
use App\Models\User;
// use Kreait\Firebase\Database;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use Kreait\Firebase\Contract\Database;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

class OrderController extends Controller
{
    protected $database;
    public function __construct(Database $database)
    {
        $this->database = $database;
    }
    public function index(Request $request)
    {
        $vendor_id = Auth::user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.order_status_pending') : null;

        $page_heading = "Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $status = isset($_GET['status']) ? $_GET['status'] : '';
        $list = OrderModel::with(['customer', 'driver'])->where('store_id', $vendor_id);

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
        $list = $list->orderBy('order_id', 'desc')->paginate(10);
        return view('vendor.orders.list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    public function details(Request $request, $id)
    {
        $vendor_id = Auth::user()->id;

        $page_heading = "Orders Details";

        $list = OrderModel::where('store_id', $vendor_id)->with('products', 'products.product_attribute_list','products.product_variation_list','products.product_variation_list.product_variation_attribute_value','products.product_variation_list.product_variation_attribute', 'products.product_attribute_list.product', 'customer', 'store', 'driver')->where(['order_id' => $id])->get()->first();
        $shiping_address = \App\Models\UserAdress::get_address_details($list->address_id);

        $show_cancel = 0;
        $show_accept = 0;
        $show_reject = 0;
        $show_pending_payment = 0;
        $show_ready_for_delivery = 0;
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
            $show_ready_for_delivery = 1;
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

        return view('vendor.orders.details', compact('page_heading', 'list', 'show_cancel', 'shiping_address', 'show_accept', 'show_reject', 'show_pending_payment', 'show_ready_for_delivery', 'waiting_for_driver', 'show_dispatched', 'show_delivered', 'show_return', 'on_the_way'));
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
            $store_id = Auth::user()->id;
            $order = OrderModel::with(['products'])
                ->where(['order_id' => $request->order_id, 'store_id' => $store_id])->first();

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
                        $res = $this->ready_for_delivery($order);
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

    public function accept_order($item)
    {
        $item->status = config("global.order_payment_completed");
        $item->updated_at = gmdate('Y-m-d H:i:s');
        $item->save();

        $order_history =  new OrderStatusHistroy();
        $order_history->order_id  = $item->order_id;
        $order_history->order_status = $item->status;
        $order_history->created_at = gmdate('Y-m-d H:i:s');
        $order_history->updated_at = gmdate('Y-m-d H:i:s');
        $order_history->save();
        $status = "1";
        
        $paytab_input = array(
                            "profile_id"=>(string)config('global.paytab_profile_id')  ,
                            "tran_type"=> "capture",
                            "tran_class"=> "ecom",
                            "cart_id"=>$item->invoice_id,
                            "cart_currency"=> (string)config('global.default_currency_code'),
                            "cart_amount"=>$item->grand_total,
                            "cart_description"=> 'Order complete for '.$item->invoice_id,
                            "tran_ref"=>$item->transaction_ref
                        );
                        $resp = paytab_init($paytab_input);
        
        $user = User::find($item->store_id);
        $user->consicutive_reject_counter=0;
        $user->save();
                    
        $message = "Order Accepted Successfully ";
        if (config('global.server_mode') == 'local') {
            Artisan::call('send_status_nottification:order ' . $item->order_id);
            Artisan::call('send_status_nottification:seller ' . $item->order_id);
        } else {
            exec("php " . base_path() . "/artisan send_status_nottification:order " . $item->order_id . " > /dev/null 2>&1 & ");
            exec("php " . base_path() . "/artisan send_status_nottification:seller " . $item->order_id . " > /dev/null 2>&1 & ");
        }
        
        exec("php ".base_path()."/artisan make_ecom_order:processing ".$item->order_id." > /dev/null 2>&1 & ");

        return ['status' => $status, 'message' => $message];
    }

    public function reject_order($item)
    {
        $order_id = $item->order_id;
        if ($item->status == config('global.order_status_pending')) {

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
            if (config('global.server_mode') == 'local') {
                Artisan::call('send_status_nottification:order ' . $item->order_id);
                Artisan::call('send_status_nottification:seller ' . $item->order_id);
                Artisan::call('update_stock:product ' . $order_id);
            } else {
                exec("php " . base_path() . "/artisan send_status_nottification:order " . $item->order_id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan send_status_nottification:seller " . $item->order_id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan update_stock:product " . $order_id . " > /dev/null 2>&1 & ");
            }
        } else {
            $status = "0";
            $message = "You cant reject this order now";
        }

        return ['status' => $status, 'message' => $message];
    }

    public function ready_for_delivery($item)
    {
        if ($item->status == config('global.order_payment_completed')) {
            $item = OrderModel::find($item->order_id);
            $item->status = config("global.order_status_ready_for_delivery");
            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->order_otp = generate_otp(3);
            $item->save();

            $order_history =  new OrderStatusHistroy();
            $order_history->order_id  = $item->order_id;
            $order_history->order_status = $item->status;
            $order_history->created_at = gmdate('Y-m-d H:i:s');
            $order_history->updated_at = gmdate('Y-m-d H:i:s');
            $order_history->save();
            $status = "1";
            $message = "Order Status Changed to Ready For Delivery.";
            if (config('global.server_mode') == 'local') {
                Artisan::call('send_status_nottification:order ' . $item->order_id);
                Artisan::call('send_status_nottification:driver ' . $item->order_id);
            } else {
                exec("php " . base_path() . "/artisan send_status_nottification:order " . $item->order_id . " > /dev/null 2>&1 & ");
                //exec("php " . base_path() . "/artisan send_status_nottification:driver " . $item->order_id . " > /dev/null 2>&1 & ");
                exec("php ".base_path()."/artisan assign_driver:order ".$item->order_id." ecomerce > /dev/null 2>&1 & ");
            }
        } else {
            $status = "0";
            $message = "You cant change status of this order now";
        }

        return ['status' => $status, 'message' => $message];
    }

    public function store_deliver_order($item, $otp)
    {
        if ($item->request_deligate == OWN_DELIGATE_ID) {
            if ($item->status == config('global.order_status_ready_for_delivery')) {
                if ($item->order_otp == $otp) {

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
                    if (config('global.server_mode') == 'local') {
                        Artisan::call('send_status_nottification:order ' . $item->order_id);
                    } else {
                        exec("php " . base_path() . "/artisan send_status_nottification:order " . $item->order_id . " > /dev/null 2>&1 & ");
                    }
                    exec("php ".base_path()."/artisan create_charge:ecomerce ".$item->order_id." > /dev/null 2>&1 & "); 
                    exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & "); 
                    exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." ecomerce > /dev/null 2>&1 & ");
                } else {
                    $status = "0";
                    $message = "invalid otp";
                }
            } else {
                $status = "0";
                $message = "You cant change status of this order now";
            }
        } else {
            $status = "0";
            $message = "Its not own pickup";
        }

        return ['status' => $status, 'message' => $message];
    }
}
