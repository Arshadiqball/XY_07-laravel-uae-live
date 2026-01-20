<?php

namespace App\Http\Controllers\admin;

use Illuminate\Http\Request;
use App\Models\SettingsModel;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use App\Models\ServiceRequestStatusDescription;

class ServiceRequestController extends Controller
{
    public function index(Request $request)
    {
        if (!get_user_permission('service_requests', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Service Requests";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
		$status = $_GET['status'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = ServiceRequest::with(['user' => function ($q) {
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
		if ($status != '') {
            $list = $list->where('status', $status);
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.service_requests.list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    public function service_requests_reviews(Request $request)
    {
        if (!get_user_permission('service_requests', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Service Requests";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = ServiceRequest::with(['user' => function ($q) {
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
        return view('admin.service_requests.review_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }
    public function verify_service_review($order_id)
    {
        $status = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $order = ServiceRequest::find($order_id);
        $order->store_review_verified = 1;
        $order->updated_at = gmdate('Y-m-d H:i:s');
        if($order->save()){
            $status = "1";
            $message = "Review verified successfully";
            $avg_select = ServiceRequest::where(['store_id'=>$order->store_id])->where('store_review_verified','=',1)->avg('rating');
            $count_select = ServiceRequest::where(['store_id'=>$order->store_id])->where('store_review_verified','=',1)->count('id');
            $vendor = User::find($order->store_id);
            $vendor->rating = $avg_select;
            $vendor->rated_users = $count_select;
            $vendor->save();
        }else{
            $message = "Faild to verify review";
        }
        

        return ['status' => $status, 'message' => $message];
    }
    public function serviceREquest($id)
    {
    }
    function service_details($id, REQUEST $request)
    {
        if (!get_user_permission('service_request_details', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Service Request Details";
        $list = ServiceRequest::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }])->where(['id' => $id])->get()->first();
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

        if ($list->status == config('global.service_status_pending')) {
            // $show_cancel = 1;
            $show_accept = 1;
            $show_reject = 1;
        } elseif ($list->status == config('global.service_quote_added')) {
            $waiting_for_customer = 1;
        } elseif ($list->status == config('global.service_quote_accepted')) {
            $show_service_on_the_way = 1;
        } elseif ($list->status == config('global.service_on_the_way')) {
            $show_service_work_started = 1;
        } elseif ($list->status == config('global.service_work_started')) {
            $show_complete = 1;
        } elseif ($list->status == config('global.service_work_completed')) {
            $show_pending_payment = 1;
        } elseif ($list->status == config('global.service_payment_completed')) {
            $show_finish = 1;
        }
        return view('admin.service_requests.detail', compact('list', 'page_heading', 'show_cancel', 'show_accept', 'show_reject', 'waiting_for_customer', 'show_service_on_the_way', 'show_service_work_started', 'show_complete', 'show_pending_payment', 'show_finish'));
    }
    public function accept(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'id' => 'required',
            //'amount' => 'required',
            //'service_charges' => 'required',
            //'accept_note' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
            $order = ServiceRequest::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->status == config('global.service_status_pending')) {
                        DB::beginTransaction();
                        try {
                            $settings = SettingsModel::first();
                            $tax_percentage = 0;
                            if (isset($settings->tax_percentage)) {
                                $tax_percentage = $settings->tax_percentage;
                            }
                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_quote_accepted");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            //$item->amount = $request->amount??0;
                            //$item->service_charges = $request->service_charges??;
                            // $total = $request->amount + $request->service_charges;
                            // $tax   = ($total * $tax_percentage) / 100;
                            // $item->tax = $tax;
                            // $item->total_amount = $tax + $total;
                            // $item->accept_note = $request->accept_note;
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Request Submitted Successfully";
                            if (config('global.server_mode') == 'local') {
                                Artisan::call('service_request:seller ' . $request->id);
                                Artisan::call('service_request:user ' . $request->id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->id . " > /dev/null 2>&1 & ");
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

            
            $order = ServiceRequest::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->status == config('global.service_status_pending')) {
                        DB::beginTransaction();
                        try {

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_status_rejected");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Rejected Successfully";
                            if (config('global.server_mode') == 'local') {
                                Artisan::call('service_request:seller ' . $request->id);
                                Artisan::call('service_request:user ' . $request->id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->id . " > /dev/null 2>&1 & ");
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

            
            $order = ServiceRequest::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->status == config('global.service_quote_accepted')) {
                        DB::beginTransaction();
                        try {

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_on_the_way");
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Status Changed Successfully";
                            if (config('global.server_mode') == 'local') {
                                Artisan::call('service_request:seller ' . $request->id);
                                Artisan::call('service_request:user ' . $request->id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->id . " > /dev/null 2>&1 & ");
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
    public function work_start(REQUEST $request)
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

            
            $order = ServiceRequest::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->status == config('global.service_on_the_way')) {
                        if($order->otp == $request->otp){
                            DB::beginTransaction();
                            try {
    
                                $item = ServiceRequest::find($order->id);
                                $item->status = config("global.service_work_started");
                                $item->updated_at = gmdate('Y-m-d H:i:s');
                                $item->save();
    
                                $order_history =  new ServiceRequestStatusDescription();
                                $order_history->service_request_id  = $item->id;
                                $order_history->status = $item->status;
                                $order_history->description = service_status($item->status);
                                $order_history->created_at = gmdate('Y-m-d H:i:s');
                                $order_history->updated_at = gmdate('Y-m-d H:i:s');
                                $order_history->save();
                                DB::commit();
                                $status = "1";
                                $message = "Service Status Changed Successfully";
                                if (config('global.server_mode') == 'local') {
                                    Artisan::call('service_request:seller ' . $request->id);
                                    Artisan::call('service_request:user ' . $request->id);
                                } else {
                                    exec("php " . base_path() . "/artisan service_request:seller " . $request->id . " > /dev/null 2>&1 & ");
                                    exec("php " . base_path() . "/artisan service_request:user " . $request->id . " > /dev/null 2>&1 & ");
                                }
                            } catch (\Exception $e) {
                                DB::rollback();
                                $message = "Transaction Faild: " . $e->getMessage();
                            }
                        }else{
                            $message = "Invalid otp provided";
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
    public function work_complete(REQUEST $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [

            'id' => 'required'

        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            
            $order = ServiceRequest::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    if ($order->status == config('global.service_work_started')) {
                        DB::beginTransaction();
                        try {

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_work_completed");
                            $item->complete_note = $request->note;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->completed_on = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Status Changed Successfully";
                            if (config('global.server_mode') == 'local') {
                                Artisan::call('service_request:seller ' . $request->id);
                                Artisan::call('service_request:user ' . $request->id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->id . " > /dev/null 2>&1 & ");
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

            
            $order = ServiceRequest::where('id', $request->id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if (true) {
                    //if ($order->status == config('global.service_payment_completed')) {
                        DB::beginTransaction();
                        try {

                            $item = ServiceRequest::find($order->id);
                            $item->status = config("global.service_service_completed");
                            $item->payment_note = $request->note;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            $item->save();

                            $order_history =  new ServiceRequestStatusDescription();
                            $order_history->service_request_id  = $item->id;
                            $order_history->status = $item->status;
                            $order_history->description = service_status($item->status);
                            $order_history->created_at = gmdate('Y-m-d H:i:s');
                            $order_history->updated_at = gmdate('Y-m-d H:i:s');
                            $order_history->save();
                            DB::commit();
                            $status = "1";
                            $message = "Service Finished Successfully";
                            if (config('global.server_mode') == 'local') {
                                Artisan::call('service_request:seller ' . $request->id);
                                Artisan::call('service_request:user ' . $request->id);
                                Artisan::call('service:commission ' . $request->id);
                            } else {
                                exec("php " . base_path() . "/artisan service_request:seller " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service_request:user " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan service:commission " . $request->id . " > /dev/null 2>&1 & ");
                            }
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Faild: " . $e->getMessage();
                        }
                    // } else {
                    //     $message = "You cant change status of  this service now";
                    // }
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
}
