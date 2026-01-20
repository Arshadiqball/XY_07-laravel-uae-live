<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WholesaleOrder;
use Illuminate\Http\Request;
use App\Models\WholeSaleProducts;
use App\Models\WholeSaleProductImages;
use App\Models\VendorModel;
use App\Models\User;
use App\Models\WholeSaleRequests;
use App\Models\SettingsModel;
use App\Models\WholeSaleRequestStatusDescription;
use App\Models\UserAdress;
use DB,Validator;

class WholeSaleController extends Controller
{
    //
    public function index(Request $request)
    {
        if (!get_user_permission('wholesale_requests','r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Wholesale Requests";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $status = $_GET['status'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = WholeSaleRequests::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        },'product']);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', '=', $order_id);
        }
        if ($status != '') {
            $list = $list->where('request_status', $status);
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        
        return view('admin.wholesale_requests.list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    public function serviceREquest($id)
    {
    }
    function details($id, REQUEST $request)
    {
        if (!get_user_permission('wholesale_request_details', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Wholesale Request Details";
        $list = WholeSaleRequests::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        },'product'])->where(['id' => $id])->get()->first();
        //printr($list->toArray()); exit;
        $show_cancel = 0;
        $show_accept = 0;
        $show_reject = 0;
        $waiting_for_customer = 0;
        $show_service_on_the_way = 0;
        $show_service_work_started = 0;
        $show_complete = 0;
        $show_pending_payment = 0;
        $show_finish = 0;

        if ($list->request_status == config('global.wholesale_status_pending')) {
            // $show_cancel = 1;
            $show_accept = 1;
            $show_reject = 1;
        } elseif ($list->request_status == config('global.wholesale_quote_added')) {
            $waiting_for_customer = 1;
        } elseif ($list->request_status == config('global.wholesale_quote_accepted')) {
            $show_pending_payment = 1;
        }  elseif ($list->request_status == config('global.wholesale_on_the_way')) {
            $show_finish = 1;
        } elseif ($list->request_status == config('global.wholesale_payment_completed')) {
            $show_service_on_the_way = 1;
        } 
        return view('admin.wholesale_requests.detail', compact('list', 'page_heading', 'show_cancel', 'show_accept', 'show_reject', 'waiting_for_customer', 'show_service_on_the_way', 'show_service_work_started', 'show_complete', 'show_pending_payment', 'show_finish'));
    }
    public function accept(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'id' => 'required',
            'amount' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
            $order = WholeSaleRequests::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->request_status == config('global.wholesale_status_pending')) {
                        DB::beginTransaction();
                        try {
                            $settings = SettingsModel::first();
                            $tax_percentage = 0;
                            if (isset($settings->tax_percentage)) {
                                $tax_percentage = $settings->tax_percentage;
                            }
                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_quote_added");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->unit_price = $request->amount;
                            
                            $total = $request->amount * $item->required_quantity;
                            $tax   = ($total * $tax_percentage) / 100;
                            $item->tax = $tax;
                            $item->total_amount = $total;
                            $item->grand_total = $tax + $total;
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Quote Submited Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "Request Already Accepted";
                    }
                } else {
                    $message = "Sorry its not your order";
                }
            } else {
                $status = "0";
                $message = "No order found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function reject(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
            $order = WholeSaleRequests::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->status == config('global.wholesale_status_pending')) {
                        DB::beginTransaction();
                        try {

                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_status_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Request Rejected Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "You cant reject this service now";
                    }
                } else {
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    public function on_the_way(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'id' => 'required',
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
            $order = WholeSaleRequests::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->request_status == config('global.wholesale_payment_completed')) {
                        DB::beginTransaction();
                        try {

                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_on_the_way");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Product Ready for delivery";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "You cant change status of  this service now";
                    }
                } else {
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
    
    public function finish(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'id' => 'required',

        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
            $order = WholeSaleRequests::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->request_status == config('global.wholesale_on_the_way')) {
                        DB::beginTransaction();
                        try {

                            $item = WholeSaleRequests::find($order->id);
                            $item->request_status = config("global.wholesale_completed");
                            //$item->payment_note = $request->note;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new WholeSaleRequestStatusDescription();
                            $order_history->request_id  = $item->id;
                            $order_history->status = $item->request_status;
                            $order_history->description = wholesale_status($item->request_status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Request Completed Successfully";
                            if (config('global.server_mode') == 'local') {
                                \Artisan::call('wholesale_request:seller ' . $request->request_id);
                                \Artisan::call('wholesale_request:user ' . $request->request_id);
                            } else { 
                                exec("php " . base_path() . "/artisan wholesale_request:seller " . $request->request_id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan wholesale_request:user " . $request->request_id . " > /dev/null 2>&1 & ");
                            }
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    } else {
                        $message = "You cant change status of  this service now";
                    }
                } else {
                    $message = "Sorry its not your service";
                }
            } else {
                $status = "0";
                $message = "No service found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }

    public function wholesale_requests_reviews(Request $request)
    {
        if (!get_user_permission('service_requests', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Whole Requests";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = WholeSaleRequests::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }]);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('service_invoice_id', '=', $order_id);
        }

        $list=$list->where('review','!=',NULL);

        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.wholesale_requests.review', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
}
