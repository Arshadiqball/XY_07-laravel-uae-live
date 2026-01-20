<?php

namespace App\Http\Controllers\Admin;

use App\Models\VendorModel;
use App\Models\ProductModel;
use App\Models\OrderModel;
use App\Models\OrderProductsModel;
use App\Models\ProfileImageChangeRequest;
use App\Models\UserDeligateServices;
use App\Models\UserTableBookings;
use Illuminate\Support\Carbon;
use DB;
use Illuminate\Http\Request;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    private function getFirstLastDate($date){
        $datefrom = date("Y-m", strtotime($date))."-01";
        $dateto = date("Y-m-t", strtotime($date));
        
        return [$datefrom, $dateto];
    }
    
    public function profile_image_requests(){
        $page_heading = "Profile Image Change Requests";
        $list = ProfileImageChangeRequest::with('user')->orderBy('id','desc')->paginate(10);
        
        return view('admin.profile_pic_change_request',compact('page_heading','list'));
    }
    
    public function accept_request($id)
    {
        $status = "0";
        $message = "";
        $o_data = [];
        $states = ProfileImageChangeRequest::find($id);
        if ($states) {
            $states->status = 1;
            
            $states->updated_at = gmdate('Y-m-d H:i:s');
            
            $states->save();
            $status = "1";
            $message = "Request Accepted successfully";
            exec("php ".base_path()."/artisan profile_image_request:accept ".$id." > /dev/null 2>&1 & ");
        } else {
            $message = "Sorry!.. You cant do this?";
        }

        echo json_encode(['status' => $status, 'message' => $message, 'o_data' => $o_data]);

    }
            
    public function dashboard(Request $request)
    {
        if (!get_user_permission('dashboard', 'r')) {
            return redirect()->route('admin.restricted_page');
        }

        $page_heading = "Dashboard";
        $users  = 0;
        $vendors = VendorModel::where('role', '!=', '1')->where(['users.deleted' => '0'])->get()->count();
        $products = ProductModel::where(['product.deleted' => 0])->get()->count();
        
        $latest_deligate_orders =  UserDeligateServices::with(['customer','driver'])->whereHas('driver')->where('driver_id','>',0)->orderBy('id', 'DESC')->limit(10)->get();
        foreach ($latest_deligate_orders as $key => $val) {
            
            $latest_deligate_orders[$key]->status_text = get_deligate_service_status_text($val->status);
        }

        $latest_orders =  OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as user_name"))->leftjoin('users', 'users.id', 'orders.user_id')->with(['customer'])->orderBy('orders.order_id', 'DESC')->whereIn("order_from", [1,2, 3])->limit(10)->get();
        /*foreach ($latest_orders as $key => $val) {
            $lowest_order_prd_status = OrderProductsModel::where('order_id', $val->order_id)->orderby('order_status', 'asc')->first();
            if (isset($lowest_order_prd_status->order_status)) {
                $latest_orders[$key]->status = $lowest_order_prd_status->order_status;
                $latest_orders[$key]->status_text = order_status($lowest_order_prd_status->order_status);
            } else {
                $latest_orders[$key]->status_text = order_status($val->status);
            }
        }*/
        
        $latest_driver_orders =  OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->with(['customer','driver'])->whereHas('driver')->where('driver_id','>',0)->orderBy('orders.order_id', 'DESC')->limit(10)->get();
        foreach ($latest_driver_orders as $key => $val) {
            
            $lowest_order_prd_status = OrderProductsModel::where('order_id', $val->order_id)->orderby('order_status', 'asc')->first();
            if (isset($lowest_order_prd_status->order_status)) {
                $latest_driver_orders[$key]->status = $lowest_order_prd_status->order_status;
                $latest_driver_orders[$key]->status_text = order_status($lowest_order_prd_status->order_status);
            } else {
                $latest_driver_orders[$key]->status_text = order_status($val->status);
            }
        }
        // 
        $latestorders_ws = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->with(['customer'])->orderBy('wholesale_orders.id', 'DESC')->limit(10)->get();
        $latestbook_res = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->with(['customer'])->orderBy('reservation_bookings.id', 'DESC')->limit(10)->get();
        $latestbook_sp = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->with(['customer'])->orderBy('service_requests.id', 'DESC')->limit(10)->get();
        // 
        $ready_for_delivery = OrderProductsModel::where('order_status', config('global.order_status_ready_for_delivery'))->join('orders', 'orders.order_id', 'order_products.order_id')->select('orders.created_at', 'orders.booking_date', 'orders.order_id', 'order_products.total', 'product_name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name", 'users.name'))->leftjoin('users', 'users.id', 'orders.user_id')->join('product', 'product.id', 'order_products.product_id')->limit(10)->get();
        //
        
        // Donut Chart Data
        $st_count['latestorders_comm'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->with(['customer'])->get()->count();
        $st_count['latestorders_ws'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->with(['customer'])->get()->count();
        $st_count['latestbook_res'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->with(['customer'])->get()->count();
        $st_count['latestbook_sp'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->with(['customer'])->get()->count();
        

//
//        
//                        
        $BarArray=[];
        
        $fivemonth = date("m", strtotime("-5 month"));
        $fivemonthyear = date("Y-m", strtotime("-5 month"));
        
        
        $monthyear_ar = $this->getFirstLastDate($fivemonthyear);
        $BarArray['month_6'] = date("F", strtotime($monthyear_ar[0]));
        $BarArray['bar_latestorders_comm_6'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->whereBetween(DB::raw('DATE(orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['bar_latestorders_ws_6'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->whereBetween(DB::raw('DATE(wholesale_orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_res_6'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->whereBetween(DB::raw('DATE(reservation_bookings.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_sp_6'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->whereBetween(DB::raw('DATE(service_requests.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        //
        $fourmonth = date("m", strtotime("-4 month"));
        $fourmonthyear = date("Y-m", strtotime("-4 month"));
        
        $monthyear_ar = $this->getFirstLastDate($fourmonthyear);
        $BarArray['month_5'] = date("F", strtotime($monthyear_ar[0]));
        $BarArray['bar_latestorders_comm_5'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->whereBetween(DB::raw('DATE(orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['bar_latestorders_ws_5'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->whereBetween(DB::raw('DATE(wholesale_orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_res_5'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->whereBetween(DB::raw('DATE(reservation_bookings.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_sp_5'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->whereBetween(DB::raw('DATE(service_requests.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        //
        $thrmonth = date("m", strtotime("-3 month"));
        $thrmonthyear = date("Y-m", strtotime("-3 month"));
        $monthyear_ar = $this->getFirstLastDate($thrmonthyear);
        $BarArray['month_4'] = date("F", strtotime($monthyear_ar[0]));
        $BarArray['bar_latestorders_comm_4'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->whereBetween(DB::raw('DATE(orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['bar_latestorders_ws_4'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->whereBetween(DB::raw('DATE(wholesale_orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_res_4'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->whereBetween(DB::raw('DATE(reservation_bookings.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_sp_4'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->whereBetween(DB::raw('DATE(service_requests.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        //
        $twomonth = date("m", strtotime("-2 month"));
        $twomonthyear = date("Y-m", strtotime("-2 month"));
        $monthyear_ar = $this->getFirstLastDate($twomonthyear);
        $BarArray['month_3'] = date("F", strtotime($monthyear_ar[0]));
        $BarArray['bar_latestorders_comm_3'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->whereBetween(DB::raw('DATE(orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['bar_latestorders_ws_3'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->whereBetween(DB::raw('DATE(wholesale_orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_res_3'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->whereBetween(DB::raw('DATE(reservation_bookings.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_sp_3'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->whereBetween(DB::raw('DATE(service_requests.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        //
        $onemonth = date("m", strtotime("-1 month"));
        $onemonthyear = date("Y-m", strtotime("-1 month"));
        $monthyear_ar = $this->getFirstLastDate($onemonthyear);
        $BarArray['month_2'] = date("F", strtotime($monthyear_ar[0]));
        $BarArray['bar_latestorders_comm_2'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->whereBetween(DB::raw('DATE(orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['bar_latestorders_ws_2'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->whereBetween(DB::raw('DATE(wholesale_orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_res_2'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->whereBetween(DB::raw('DATE(reservation_bookings.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_sp_2'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->whereBetween(DB::raw('DATE(service_requests.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        //
        $month = date("m");
        $monthyear = date("Y-m");
        $monthyear_ar = $this->getFirstLastDate($monthyear);
        $BarArray['month_1'] = date("F", strtotime($monthyear_ar[0]));
        $BarArray['bar_latestorders_comm_1'] = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'orders.user_id')->whereBetween(DB::raw('DATE(orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['bar_latestorders_ws_1'] = \App\Models\WholesaleOrder::select('wholesale_orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'wholesale_orders.user_id')->whereBetween(DB::raw('DATE(wholesale_orders.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_res_1'] = \App\Models\ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'reservation_bookings.user_id')->whereBetween(DB::raw('DATE(reservation_bookings.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        $BarArray['latestbook_sp_1'] = \App\Models\ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))->leftjoin('users', 'users.id', 'service_requests.user_id')->whereBetween(DB::raw('DATE(service_requests.created_at)'), [$monthyear_ar[0], $monthyear_ar[1]])->with(['customer'])->get()->count();
        //
        
        //echo $sixmonth." - ".$month;
        //die;
        
        //dd($st_count);
        //
        
//        $st_count['pending_count'] = OrderProductsModel::where('order_status', config('global.order_status_pending'))->where('is_returned', 0)->get()->count();
//
//        $st_count['accepted_count'] = OrderProductsModel::where('order_status', config('global.order_status_accepted'))->where('is_returned', 0)->get()->count();
//
//        $st_count['ready_for_delivery_count'] = OrderProductsModel::where('order_status', config('global.order_status_ready_for_delivery'))->where('is_returned', 0)->get()->count();
//
//        $st_count['dispatched_count'] = OrderProductsModel::where('order_status', config('global.order_status_dispatched'))->where('is_returned', 0)->get()->count();
//
//        $st_count['delivered_count'] = OrderProductsModel::where('order_status', config('global.order_status_delivered'))->where('is_returned', 0)->get()->count();
//
//        $st_count['cancelled_count'] = OrderProductsModel::where('order_status', config('global.order_status_cancelled'))->where('is_returned', 0)->get()->count();
//
//        $st_count['return_pending_count'] = OrderProductsModel::where('order_status', config('global.order_status_returned'))->where('is_returned', 1)->where('ret_status', 0)->get()->count();
//
//        $st_count['returned_count'] = OrderProductsModel::where('order_status', config('global.order_status_returned'))->where('is_returned', 1)->where('ret_status', 1)->get()->count();
//
//        $st_count['return_rejected_count'] = OrderProductsModel::where('order_status', config('global.order_status_returned'))->where('is_returned', 1)->where('ret_status', 2)->get()->count();


        $monthlyVendr = array('1' => 0, '2' => 0, '3' => 0, '4' => 0, '5' => 0, '6' => 0, '7' => 0, '8' => 0, '9' => 0, '10' => 0, '11' => 0, '12' => 0);
        $year = gmdate('Y');
        foreach ($monthlyVendr as $key => $value) {
            $monthlyVendr[$key] = VendorModel::where('role', '!=', '1')->where(['users.deleted' => '0'])->whereRaw("(EXTRACT(MONTH from created_at) = {$key} AND (EXTRACT(YEAR from created_at) = {$year}))")->count();
        }

        $last_7_days = $this->getLastNDays(7, 'Y-m-d');
        $weeklyVendr = $this->getLastNDays(7, 'N');
        $last_7_days_name = $this->getLastNDays(7, 'l');
        // $weeklyDet = VendorModel::where('role', '!=', '1')->where(['users.deleted'=>'0'])->where('created_at','>=',$last_7_days[0])->get();
        // dd($weeklyDet);
        foreach ($last_7_days as $key => $value) {
            $st = $value . ' 00:00:00';
            $end = $value . ' 23:59:59';
            $weeklyVendr[$key] = VendorModel::where('role', '!=', '1')->where(['users.deleted' => '0'])->where('created_at', '>=', $st)->where('created_at', '<=', $end)->count();
        }
        $cy = gmdate('Y');
        $yrs = [];
        $yr_array = [];
        for ($i = $cy - 6; $i <= $cy; $i++) {
            $yrs[$i] = 0;
            array_push($yr_array, $i);
        }

        $yearlyVendr = $yrs;
        foreach ($yearlyVendr as $key => $value) {
            $yearlyVendr[$key] = VendorModel::where('role', '!=', '1')->where(['users.deleted' => '0'])->whereRaw("((EXTRACT(YEAR from created_at) = {$key}))")->count();
        }

        //echo "<pre>";
        //print_r($latest_orders);
        //print_r($latestorders_ws);
        //print_r($latestbook_res);
        //print_r($latestbook_sp);
        
        //dd();
//        dd($BarArray);
        //  $todayOrderCount = DB::table('orders')->whereDate('created_at', '=', today()->toDateString())->count();
        //  $todayTotalAmount = DB::table('orders')->whereDate('created_at', '=', today()->toDateString())->sum('grand_total');
        //  $todayAdminCommission = DB::table('orders')->whereDate('created_at', today()->toDateString())->sum('admin_commission');
         
        //  $todayGatewayCommission = DB::table('orders')->whereDate('created_at', today()->toDateString())->sum('gateway_commission');
        //  $todayVendorCommission = DB::table('orders')->whereDate('created_at', today()->toDateString())->sum('vendor_commission');
        //  $todayTableBookingCount = UserTableBookings::whereDate('created_at', Carbon::today())->count();

        //  $tableOrderCount = DB::table('orders')->where("order_from", 1)->count();
        // $driveOrderCount = DB::table('orders')->where("order_from", 2)->count();
        // $walkinOrderCount = DB::table('orders')->where("order_from", 3)->count();
        // $userTableBookings = DB::table('user_table_bookings')->count();

        // // Total sum of all orders and bookings
        // $totalOrders = $tableOrderCount + $driveOrderCount + $walkinOrderCount + $userTableBookings;

        // // Prevent division by zero
        // $tableOrderPercentage = $totalOrders > 0 ? round(($tableOrderCount / $totalOrders) * 100, 2) : 0;
        // $driveOrderPercentage = $totalOrders > 0 ? round(($driveOrderCount / $totalOrders) * 100, 2) : 0;
        // $walkinOrderPercentage = $totalOrders > 0 ? round(($walkinOrderCount / $totalOrders) * 100, 2) : 0;
        // $tableBookingPercentage = $totalOrders > 0 ? round(($userTableBookings / $totalOrders) * 100, 2) : 0;
        // Get 'from' and 'to' dates from the request
        $from = $request->input('from');
        $to = $request->input('to');

       
        // $fromDate = $from ? Carbon::parse($from)->startOfDay() : Carbon::today()->startOfDay();
        // $toDate = $to ? Carbon::parse($to)->endOfDay() : Carbon::today()->endOfDay();
        // $fromDate = $from 
        //     ? Carbon::parse($from)->toDateTimeString() 
        //     : Carbon::now()->subDay()->toDateTimeString(); // 24 hours ago from the current time

        // $toDate = $to 
        //     ? Carbon::parse($to)->toDateTimeString() 
        //     : Carbon::now()->toDateTimeString(); // Current date and time


     
        // $todayOrderCount = DB::table('orders')->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->count();

      
        // $todayTotalAmount = DB::table('orders')->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->sum('grand_total');

        // // Admin Commission
        // $todayAdminCommission = DB::table('orders')->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->sum('admin_commission');

        // // Gateway Commission
        // $todayGatewayCommission = DB::table('orders')->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->sum('gateway_commission');

        // // Vendor Commission
        // $todayVendorCommission = DB::table('orders')->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->selectRaw('SUM(vendor_commission - tip_amount) as vendor_commission')->value('vendor_commission');;

        // // Table Booking Count
        // $todayTableBookingCount = UserTableBookings::whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->count();

        // // Order Types Count
        // $tableOrderCount = DB::table('orders')->where("order_from", 1)->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->count();
        // $driveOrderCount = DB::table('orders')->where("order_from", 2)->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->count();
        // $walkinOrderCount = DB::table('orders')->where("order_from", 3)->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->count();

        // // Table Booking Count from user_table_bookings
        // $userTableBookings = DB::table('user_table_bookings')->whereDate('created_at', '>=', $fromDate)->whereDate('created_at', '<=', $toDate)->count();

        // // Total sum of all orders and bookings
        // $totalOrders = $tableOrderCount + $driveOrderCount + $walkinOrderCount + $userTableBookings;

        
        // $tableOrderPercentage = $totalOrders > 0 ? round(($tableOrderCount / $totalOrders) * 100, 2) : 0;
        // $driveOrderPercentage = $totalOrders > 0 ? round(($driveOrderCount / $totalOrders) * 100, 2) : 0;
        // $walkinOrderPercentage = $totalOrders > 0 ? round(($walkinOrderCount / $totalOrders) * 100, 2) : 0;
        // $tableBookingPercentage = $totalOrders > 0 ? round(($userTableBookings / $totalOrders) * 100, 2) : 0;


        if (empty($from) && empty($to)) {
            
            $today = Carbon::today()->toDateString();
        
            $todayOrderCount = DB::table('orders')->whereDate('created_at', $today)->count();
            $todayTotalAmount = DB::table('orders')->whereDate('created_at', $today)->sum('grand_total');
            $todayAdminCommission = DB::table('orders')->whereDate('created_at', $today)->sum('admin_commission');
            $todayGatewayCommission = DB::table('orders')->whereDate('created_at', $today)->sum('gateway_commission');
            $todayVendorCommission = DB::table('orders')->whereDate('created_at', $today)
                ->selectRaw('SUM(vendor_commission) as vendor_commission')
                ->value('vendor_commission');
        
            $todayTableBookingCount = UserTableBookings::whereDate('created_at', $today)->count();
        
            $tableOrderCount = DB::table('orders')->where('order_from', 1)->whereDate('created_at', $today)->count();
            $driveOrderCount = DB::table('orders')->where('order_from', 2)->whereDate('created_at', $today)->count();
            $walkinOrderCount = DB::table('orders')->where('order_from', 3)->whereDate('created_at', $today)->count();
        
            $userTableBookings = DB::table('user_table_bookings')->whereDate('created_at', $today)->count();
        } else {
            
            $fromDate = $from ? Carbon::parse($from)->startOfDay() : Carbon::now()->subDay()->startOfDay();
            $toDate = $to ? Carbon::parse($to)->endOfDay() : Carbon::now()->endOfDay();
        
            $todayOrderCount = DB::table('orders')->whereBetween('created_at', [$fromDate, $toDate])->count();
            $todayTotalAmount = DB::table('orders')->whereBetween('created_at', [$fromDate, $toDate])->sum('grand_total');
            $todayAdminCommission = DB::table('orders')->whereBetween('created_at', [$fromDate, $toDate])->sum('admin_commission');
            $todayGatewayCommission = DB::table('orders')->whereBetween('created_at', [$fromDate, $toDate])->sum('gateway_commission');
            $todayVendorCommission = DB::table('orders')->whereBetween('created_at', [$fromDate, $toDate])
                ->selectRaw('SUM(vendor_commission) as vendor_commission')
                ->value('vendor_commission');
        
            $todayTableBookingCount = UserTableBookings::whereBetween('created_at', [$fromDate, $toDate])->count();
        
            $tableOrderCount = DB::table('orders')->where('order_from', 1)->whereBetween('created_at', [$fromDate, $toDate])->count();
            $driveOrderCount = DB::table('orders')->where('order_from', 2)->whereBetween('created_at', [$fromDate, $toDate])->count();
            $walkinOrderCount = DB::table('orders')->where('order_from', 3)->whereBetween('created_at', [$fromDate, $toDate])->count();
        
            $userTableBookings = DB::table('user_table_bookings')->whereBetween('created_at', [$fromDate, $toDate])->count();
        }
        
        // ✅ Total and percentages
        $totalOrders = $tableOrderCount + $driveOrderCount + $walkinOrderCount + $userTableBookings;
        
        $tableOrderPercentage = $totalOrders > 0 ? round(($tableOrderCount / $totalOrders) * 100, 2) : 0;
        $driveOrderPercentage = $totalOrders > 0 ? round(($driveOrderCount / $totalOrders) * 100, 2) : 0;
        $walkinOrderPercentage = $totalOrders > 0 ? round(($walkinOrderCount / $totalOrders) * 100, 2) : 0;
        $tableBookingPercentage = $totalOrders > 0 ? round(($userTableBookings / $totalOrders) * 100, 2) : 0;
       
        





         $activevendors = VendorModel::where('role', '!=', '1')->where(['users.deleted' => '0','active' => 1])->get()->count();

         $topvendors = VendorModel::select('users.id', 'users.name','users.email','users.dial_code','users.phone', 'users.activity_type_id', 'industry_types.name as industry', 'users.active', 'users.updated_at', 'users.created_at', DB::raw('SUM(orders.vendor_commission) as total_vendor_commission'))
                    ->leftJoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
                    ->leftJoin('industry_types', 'industry_types.id', '=', 'vendor_details.industry_type')
                    ->leftJoin('user_account_types', 'user_account_types.user_id', '=', 'users.id')
                    ->leftJoin('orders', 'orders.store_id', '=', 'users.id') // Assuming orders table has 'vendor_id' and 'vendor_commission'
                    ->where('users.deleted', '0')
                    ->where('users.role', '2')
                    ->groupBy('users.id', 'users.name', 'users.activity_type_id', 'industry_types.name', 'users.active', 'users.updated_at', 'users.created_at')
                    ->havingRaw('SUM(orders.vendor_commission) > 0')
                    ->orderByDesc('total_vendor_commission') 
                    ->limit(5) 
                    ->get();
 

        return view('admin.dashboard', compact('page_heading','topvendors','from','to','tableOrderPercentage','todayGatewayCommission','driveOrderPercentage','walkinOrderPercentage','tableBookingPercentage','todayVendorCommission','activevendors','todayOrderCount','todayTableBookingCount','todayAdminCommission','todayTotalAmount', 'vendors','latest_driver_orders','latest_deligate_orders', 'products','BarArray', 'latest_orders','latestorders_ws','latestbook_res','latestbook_sp', 'ready_for_delivery', 'st_count', 'monthlyVendr', 'weeklyVendr', 'yearlyVendr', 'last_7_days_name'));
    }
    function getLastNDays($days, $format = 'd/m')
    {
        $m = gmdate("m");
        $de = gmdate("d");
        $y = gmdate("Y");
        $dateArray = array();
        for ($i = 0; $i <= $days - 1; $i++) {
            $dateArray[] =  gmdate($format, mktime(0, 0, 0, $m, ($de - $i), $y));
        }
        return array_reverse($dateArray);
    }
}
