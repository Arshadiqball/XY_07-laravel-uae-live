<?php

namespace App\Http\Controllers\vendor;

use Illuminate\Http\Request;
use App\Models\GymSubscription;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

class GymOrderController extends Controller
{
    public function index(Request $request)
    {
        $store_id = auth()->user()->id;
        $statusType = ($request->statusType ?? null) == 'pending' ? config('global.gym_status_pending') : null;
        $page_heading = "Gym Subscriptions";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $list = GymSubscription::where('store_id', $store_id)
            ->with(['user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }, 'store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }]);
        if (!is_null($statusType)) {
            $list = $list->where('subscription_status', $statusType);
        }
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('subscription_invoice_id', 'ilike', '%' . $order_id . '%');
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('vendor.gym_subscriptions.list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor'));
    }
    function details($id, REQUEST $request)
    {
        $page_heading = "Subscription Details";
        $list = GymSubscription::where('store_id', auth()->user()->id)
            ->with(['user' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }, 'store' => function ($q) {
                $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
            }])->where(['id' => $id])->get()->first();
        //printr($list->toArray()); exit;
        $show_cancel = 0;
        $show_accept = 0;
        $show_reject = 0;

        if ($list->subscription_status == config('global.gym_status_pending')) {
            $show_accept = 1;
            $show_reject = 1;
            $show_cancel = 1;
        }

        return view('vendor.gym_subscriptions.detail', compact('list', 'page_heading', 'show_cancel', 'show_accept', 'show_reject'));
    }

    public function change_status(Request $request)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $errors = [];

        $validator = Validator::make($request->all(), [
            'id' => 'required',
            'subscription_no' => 'nullable',
            'accept_note' => 'nullable',
            'status_id' => 'required'
        ]);

        if ($validator->fails()) {
            $status = "0";
            $message = "Validation error occured";
            $errors = $validator->messages();
        } else {

            $user_id = auth()->id();
            $order = GymSubscription::where('id', $request->id)->where('user_id', $user_id)->get();

            if ($order->count() > 0) {
                $order = $order->first();
                if ($order->store_id == $user_id) {
                    if ($order->subscription_status == config('global.gym_status_pending')) {
                        DB::beginTransaction();
                        try {

                            $item = GymSubscription::find($order->id);
                            $item->subscription_status = $request->status_id;
                            $item->updated_at = gmdate('Y-m-d H:i:s');
                            if ($request->status_id == config('global.gym_status_completed')) {
                                $item->subscription_number = $request->subscription_no;
                                $item->note = $request->accept_note;
                            }
                            $item->save();
                            DB::commit();
                            $status = "1";
                            $message = "Subscription status changed successfully";
                            if (config('global.server_mode') == 'local') {
                                Artisan::call('gym_subscription:seller ' . $request->id);
                                Artisan::call('gym_subscription:user ' . $request->id);
                            } else {
                                exec("php " . base_path() . "/artisan gym_subscription:seller " . $request->id . " > /dev/null 2>&1 & ");
                                exec("php " . base_path() . "/artisan gym_subscription:user " . $request->id . " > /dev/null 2>&1 & ");
                            }
                        } catch (\Exception $e) {
                            DB::rollback();
                            $message = "Transaction Failed: " . $e->getMessage();
                        }
                    } else {
                        $message = "Request Already Processed";
                    }
                } else {
                    $message = "Sorry its not your subscription";
                }
            } else {
                $status = "0";
                $message = "No subscription found";
            }
        }
        return response()->json(['status' => $status, 'errors' => (object)$errors, 'message' => $message, 'oData' => (object)$o_data], 200);
    }
}
