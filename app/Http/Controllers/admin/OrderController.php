<?php

namespace App\Http\Controllers\admin;

use App\Models\User;
use App\Models\OrderModel;
use App\Models\UserAdress;
use Illuminate\Http\Request;
use App\Exports\ExportReports;
use App\Models\WholesaleOrder;
use App\Models\OrderProductsModel;
use App\Models\OrderStatusHistroy;
use App\Models\WholesaleOrderItem;
use App\Models\UserDeligateServices;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Maatwebsite\Excel\Facades\Excel;
use Kreait\Firebase\Contract\Database;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use App\Models\DriverCloseOrderRequests;

class OrderController extends Controller
{
    public function __construct(Database $database)
    {
        $this->database = $database;
    }
    
    public function close_requests(Request $request)
    {
        if (!get_user_permission('orders', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Driver Close Order Requests";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $status = $_GET['status'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = DriverCloseOrderRequests::with(['order','deligate_request','order.customer','deligate_request.customer','user']);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        
        if ($status != '') {
            $list = $list->where('request_status', $status);
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);

       // printr($list->toArray()); exit;
        return view('admin.orders.driver_close_order_requests', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    
     public function accept_close_request(REQUEST $request)
    {
        $status = "0";
        $message = "Unknown Request";
        $errors = [];

        $rules = [
            'id' => 'required',
        ];

        

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $check =  DriverCloseOrderRequests::where(['id'=>$request->id])->get();
            if($check->count() > 0){
                $check = $check->first();
                if($check->request_status == 0){
                    $item =  DriverCloseOrderRequests::find($check->id);
                    $item->request_status = 1;
                    $item->updated_at = gmdate('Y-m-d H:i:s');
                    $item->save();
                    
                    $status = "1";
                    $message = "Request accepted successfully";
                    exec("php ".base_path()."/artisan close_driver:requests ".$item->id." > /dev/null 2>&1 & ");
                    exec("php ".base_path()."/artisan driver_close_order_request:accept ".$item->id." > /dev/null 2>&1 & ");
                    
                }else{
                    $message = "Request already accepted";
                }
            }else{
                $message = "invalid request";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message], 200);
    }

    public function index(Request $request)
    {
        $filter = $request->input('filter');
        $vendor_id = $request->query('store_id');
        if (!get_user_permission('orders', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Table Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $status = $_GET['status'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::with('customer');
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

        if(!empty($vendor_id)) {
            $list->where("store_id", $vendor_id);
        }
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
        $list = $list->where("order_from", 1)->orderBy('order_id', 'desc')->paginate(10);
        
        $type_food = OrderModel::FoodOrderCode;
        return view('admin.orders.order_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'type_food', 'vendor_id'));
    }
    public function details(Request $request, $id)
    {
        if (!get_user_permission('order_details', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Orders Details";

        $list = OrderModel::with('products', 'products.product_attribute_list','products.product_variation_list','products.product_variation_list.product_variation_attribute_value','products.product_variation_list.product_variation_attribute', 'products.product_attribute_list.product', 'customer', 'store', 'driver')->where(['order_id' => $id])->get()->first();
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
        
        
        //printr($list->toArray());

        return view('admin.orders.order_details', compact('page_heading', 'list', 'show_cancel', 'shiping_address', 'show_accept', 'show_reject', 'show_pending_payment', 'show_ready_for_delivery', 'waiting_for_driver', 'show_dispatched', 'on_the_way', 'show_delivered', 'show_return'));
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

            $order = OrderModel::with(['products'])
                ->where(['order_id' => $request->order_id])->first();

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
        $message = "Order Accepted Successfully Please Wait for payment";
        if (config('global.server_mode') == 'local') {
            Artisan::call('send_status_nottification:order ' . $item->order_id);
            Artisan::call('send_status_nottification:seller ' . $item->order_id);
        } else {
            exec("php " . base_path() . "/artisan send_status_nottification:order " . $item->order_id . " > /dev/null 2>&1 & ");
            exec("php " . base_path() . "/artisan send_status_nottification:seller " . $item->order_id . " > /dev/null 2>&1 & ");
        }
        
        if($item->scheduled_date == ""){
            exec("php ".base_path()."/artisan make_order:processing ".$item->order_id." > /dev/null 2>&1 & ");
        }
        
        if($item->ordet_type==0){
            exec("php ".base_path()."/artisan make_ecom_order:processing ".$item->order_id." > /dev/null 2>&1 & ");
        }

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
                exec("php " . base_path() . "/artisan send_status_nottification:driver " . $item->order_id . " > /dev/null 2>&1 & ");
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
                        exec("php ".base_path()."/artisan create_charge:ecomerce ".$item->order_id." > /dev/null 2>&1 & ");  
                                        
                        exec("php ".base_path()."/artisan distribut_casher_paymet:profit ".$item->order_id." > /dev/null 2>&1 & ");  
                                        
                        exec("php ".base_path()."/artisan invite_payment:distribute ".$item->order_id." ecomerce > /dev/null 2>&1 & ");
                    }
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

    public function order_reviews(Request $request)
    {
        if (!get_user_permission('orders', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        
        $page_heading = "Orders Reviews";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::with('customer','store','driver');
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

        $type_food = OrderModel::FoodOrderCode;
        return view('admin.orders.order_review_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'type_food'));
    }

    public function verify_driver_review($order_id)
    {
        $status = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $order = OrderModel::find($order_id);
        $order->driver_review_verified = 1;
        $order->updated_at = gmdate('Y-m-d H:i:s');
        if($order->save()){
            $status = "1";
            $message = "Review verified successfully";
            //find avg
            $avg_select = OrderModel::where(['driver_id'=>$order->driver_id,'driver_review_verified'=>1])->sum('driver_rating');
            $count_select = OrderModel::where(['driver_id'=>$order->driver_id,'driver_review_verified'=>1])->count('order_id');

            $avg_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id,'review_status'=>TRUE])->sum('rating');
            $count_select2 = UserDeligateServices::where(['driver_id'=>$order->driver_id,'review_status'=>TRUE])->count('id');

            $avg = ($avg_select + $avg_select2) / ($count_select + $count_select2);


            $vendor = User::find($order->driver_id);
            if($vendor){
                $vendor->rating = $avg;
                $vendor->rated_users = $count_select + $count_select2;
                $vendor->save();
            }
        }else{
            $message = "Faild to verify review";
        }


        return ['status' => $status, 'message' => $message];
    }
    public function verify_store_review($order_id)
    {
        $status = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $order = OrderModel::find($order_id);
        $order->store_review_verified = 1;
        $order->updated_at = gmdate('Y-m-d H:i:s');
        if($order->save()){
            $status = "1";
            $message = "Review verified successfully";
            //find avg
            $avg_select = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->avg('store_rating');
            $count_select = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->count('order_id');
            $vendor = User::find($order->store_id);
            $vendor->rating = $avg_select;
            $vendor->rated_users = $count_select;
            $vendor->save();
        }else{
            $message = "Faild to verify review";
        }


        return ['status' => $status, 'message' => $message];
    }


    public function driveThrough(Request $request)
    {
        if (!get_user_permission('orders', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $filter = $request->input('filter');
        $vendor_id = $request->query('store_id');
        $page_heading = "Drive Through Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $status = $_GET['status'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::with(['customer', 'store', 'driver']);
        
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
        if(!empty($vendor_id)) {
            $list->where("store_id", $vendor_id);
        }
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
        $list = $list->where("order_from", 2)->orderByDesc('order_id')->paginate(10);

        $type_food = OrderModel::FoodOrderCode;
        return view('admin.orders.drive-through-list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'type_food', 'vendor_id'));
    }

    public function walkInOrders(Request $request)
    {
        if (!get_user_permission('orders', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $filter = $request->input('filter');
        $vendor_id = $request->query('store_id');
        $page_heading = "Walk-in Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $status = $_GET['status'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::with('customer');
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
        if(!empty($vendor_id)) {
            $list->where("store_id", $vendor_id);
        }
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
        $list = $list->where("order_from", 3)->orderBy('order_id', 'desc')->paginate(10);

        $type_food = OrderModel::FoodOrderCode;
        return view('admin.orders.walk-in-list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'type_food', 'vendor_id'));
    }
}
