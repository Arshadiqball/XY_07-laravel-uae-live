<?php

namespace App\Http\Controllers\vendor;

use Illuminate\Http\Request;
use App\Models\SettingsModel;
use App\Models\WholeSaleRequests;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use App\Models\WholeSaleRequestStatusDescription;

class WholesaleOrderController extends Controller
{
    public function index(Request $request)
    {
        $page_heading = "WholeSale Orders";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.wholesale_status_pending') : null;

        $list = WholeSaleRequests::select('whole_sale_requests.*', 'users.name')
            ->leftjoin('users', 'users.id', 'whole_sale_requests.user_id')
            ->with(['customer' => function ($q) use ($name) {
                $q->where('name', 'like', '%' . $name . '%');
            }])->where('whole_sale_requests.store_id', $vendor);

        if (!is_null($statusType)) {
            $list = $list->where('request_status', $statusType);
        }

        if ($name) {
            $list = $list->whereRaw("name like '%" . $name . "%' ");
        }
        if ($order_id) {
            $list = $list->where('whole_sale_requests.invoice_id', 'like', '%' . $order_id . '%');
        }
        if ($customer) {
            $list = $list->where('whole_sale_requests.user_id', $customer);
        }
        if ($from) {
            $list = $list->whereDate('whole_sale_requests.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->whereDate('whole_sale_requests.created_at', '<=', $to . ' 23:59:59');
        }
        $list = $list->orderBy('whole_sale_requests.id', 'DESC')->paginate(10);
        $is_admin = 0;
        return view('vendor.wholeSellers.order-list', compact('page_heading', 'list', 'order_id', 'name', 'from', 'to', 'vendor', 'is_admin'));
    }

    public function details(Request $request, $id)
    {
        $vendor = auth()->user()->id;

        $page_heading = "Wholesale Order Details";

        $list = WholeSaleRequests::with('product.ProductImages', 'customer', 'store')->where(['id' => $id])->where('whole_sale_requests.store_id', $vendor)->first();

        $show_reject = 0;
        $show_accept = 0;
        $show_ready_for_delivery = 0;
        $show_delivered = 0;

        if ($list->request_status == config('global.wholesale_status_pending')) {
            $show_accept = 1;
            $show_reject = 1;
        } elseif ($list->request_status == config('global.wholesale_payment_completed')) {
            $show_ready_for_delivery = 1;
        } elseif ($list->request_status == config('global.wholesale_on_the_way')) {
            $show_delivered = 1;
        }

        return view('vendor.wholeSellers.order_details', compact('page_heading', 'list', 'show_reject', 'show_accept', 'show_ready_for_delivery', 'show_delivered'));
    }

    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        $errors = [];

        $rules = [
            'status_id' => 'required',
            'order_id' => 'required',
        ];

        if ($request->status_id == config('global.wholesale_quote_added')) {
            $rules['amount'] = 'required';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {
            $vendor = auth()->user()->id;

            $order = WholeSaleRequests::where('id', $request->order_id)->where('store_id', $vendor)->first();

            if (is_null($order)) {
                $status = "0";
                $message = "No order found";
            } else {
                DB::beginTransaction();
                try {
                    if ($request->status_id == config('global.wholesale_quote_added')) {
                        $res = $this->accept_wholesale_request($order, $request->amount);
                    }
                    if ($request->status_id == config('global.wholesale_status_rejected')) {
                        $res = $this->reject_wholesale_request($order);
                    }
                    if ($request->status_id == config('global.wholesale_on_the_way')) {
                        $res = $this->wholesale_ready_for_delivery($order);
                    }
                    if ($request->status_id == config('global.wholesale_completed')) {
                        $res = $this->wholesale_order_delivered($order);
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

    public function accept_wholesale_request($order, $amount)
    {
        $status = "0";
        $message = "";

        if ($order->request_status == config('global.wholesale_status_pending')) {
            $settings = SettingsModel::first();
            $tax_percentage = 0;
            if (isset($settings->tax_percentage)) {
                $tax_percentage = $settings->tax_percentage;
            }
            $item = $order;
            $item->request_status = config("global.wholesale_quote_added");
            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->unit_price = $amount;
            $total = $amount * $item->required_quantity;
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

            $status = "1";
            $message = "Quote Submited Successfully";
            if (config('global.server_mode') == 'local') {
                Artisan::call('wholesale_request:seller ' . $item->id);
                Artisan::call('wholesale_request:user ' . $item->id);
            } else {
                exec("php " . base_path() . "/artisan wholesale_request:seller " . $item->id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan wholesale_request:user " . $item->id . " > /dev/null 2>&1 & ");
            }
        } else {
            $message = "Request Already Accepted";
        }

        return [
            'status' => $status,
            'message' => $message
        ];
    }

    public function reject_wholesale_request($order)
    {
        $status = "0";
        $message = "";

        if ($order->request_status == config('global.wholesale_status_pending')) {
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
            $status = "1";
            $message = "Request Rejected Successfully";
            if (config('global.server_mode') == 'local') {
                Artisan::call('wholesale_request:seller ' . $item->id);
                Artisan::call('wholesale_request:user ' . $item->id);
            } else {
                exec("php " . base_path() . "/artisan wholesale_request:seller " . $item->id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan wholesale_request:user " . $item->id . " > /dev/null 2>&1 & ");
            }
        } else {
            $message = "You cant reject this request now";
        }

        return [
            'status' => $status,
            'message' => $message
        ];
    }

    public function wholesale_ready_for_delivery($order)
    {
        $status = "0";
        $message = "";

        if ($order->request_status == config('global.wholesale_payment_completed')) {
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

            $status = "1";
            $message = "Order Ready for delivery";
            if (config('global.server_mode') == 'local') {
                Artisan::call('wholesale_request:seller ' . $item->id);
                Artisan::call('wholesale_request:user ' . $item->id);
            } else {
                exec("php " . base_path() . "/artisan wholesale_request:seller " . $item->id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan wholesale_request:user " . $item->id . " > /dev/null 2>&1 & ");
            }
        } else {
            $message = "You cant change status of  this request now";
        }

        return [
            'status' => $status,
            'message' => $message
        ];
    }

    public function wholesale_order_delivered($order)
    {
        $status = "0";
        $message = "";

        if ($order->request_status == config('global.wholesale_on_the_way')) {


            $item = WholeSaleRequests::find($order->id);
            $item->request_status = config("global.wholesale_completed");

            $item->updated_at = gmdate('Y-m-d H:i:s');
            $item->save();

            $order_history =  new WholeSaleRequestStatusDescription();
            $order_history->request_id  = $item->id;
            $order_history->status = $item->request_status;
            $order_history->description = wholesale_status($item->request_status);
            $order_history->created_at = gmdate('Y-m-d H:i:s');
            $order_history->updated_at = gmdate('Y-m-d H:i:s');
            $order_history->save();

            $status = "1";
            $message = "Order Completed";
            if (config('global.server_mode') == 'local') {
                Artisan::call('wholesale_request:seller ' . $item->id);
                Artisan::call('wholesale_request:user ' . $item->id);
            } else {
                exec("php " . base_path() . "/artisan wholesale_request:seller " . $item->id . " > /dev/null 2>&1 & ");
                exec("php " . base_path() . "/artisan wholesale_request:user " . $item->id . " > /dev/null 2>&1 & ");
            }
        } else {
            $message = "You cant change status of  this request now";
        }

        return [
            'status' => $status,
            'message' => $message
        ];
    }
}
