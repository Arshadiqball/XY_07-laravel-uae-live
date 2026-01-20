<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SettingsModel;
use App\Models\UserTableBookings;
use App\Models\OrderModel;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

class TableBookingController extends Controller
{
    //

    public function index(Request $request)
    {
        $filter = $request->query('filter');
        $vendor_id = $request->query('store_id');
        $page_heading = "Table Bookings";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
		$status = $_GET['status'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = UserTableBookings::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        },'table_possition']);
        if ($from != '') {
            $list = $list->whereDate('booking_date', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('booking_date', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', '=', $order_id);
        }
		if ($status != '') {
            $list = $list->where('booking_status', $status);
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
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.table_bookings.list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'vendor_id'));
    }
    public function table_booking_reviews(Request $request)
    {
        
        $page_heading = "Table Bookings";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = UserTableBookings::with(['user' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }, 'store' => function ($q) {
            $q->select(['id', 'name', 'user_image', 'dial_code', 'phone']);
        }]);
        if ($from != '') {
            $list = $list->whereDate('booking_date', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('booking_date', '<=', $to);
        }
        if ($order_id != '') {
            $list = $list->where('invoice_id', '=', $order_id);
        }
        
        $list=$list->where('is_rated','=',1);
        
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.table_bookings.review_list', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor'));
    }

    public function verify_table_booking_review($order_id)
    {
        $status = "0";
        $message = "";
        $o_data  = [];
        $errors  = [];
        $order = UserTableBookings::find($order_id);
        $order->is_review_verified = 1;
        $order->updated_at = gmdate('Y-m-d H:i:s');
        if($order->save()){
            $status = "1";
            $message = "Review verified successfully";
            $avg_select1 = UserTableBookings::where(['store_id'=>$order->store_id])->where('is_review_verified','=',1)->sum('rating');
            $count_select1 = UserTableBookings::where(['store_id'=>$order->store_id])->where('is_review_verified','=',1)->count('id');

            $avg_select2 = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->sum('store_rating');
            $count_select2 = OrderModel::where(['store_id'=>$order->store_id])->where('store_review','!=','')->count('order_id');

            $count_select = $count_select1 + $count_select2;
            $avg_select = ($avg_select1 + $avg_select2) / $count_select;

            $vendor = User::find($order->store_id);
            $vendor->rating = $avg_select;
            $vendor->rated_users = $count_select;
            $vendor->save();
        }else{
            $message = "Faild to verify review";
        }
        

        return ['status' => $status, 'message' => $message];
    }
}
