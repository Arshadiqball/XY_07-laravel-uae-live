<?php

namespace App\Http\Controllers\vendor;

use App\Models\OrderModel;
use App\Models\AccountType;
use App\Models\VendorModel;
use App\Models\ActivityType;
use App\Models\ProductModel;
use Illuminate\Http\Request;
use App\Models\ServiceRequest;
use App\Models\GymSubscription;
use App\Models\WholeSaleRequests;
use App\Models\OrderProductsModel;
use App\Models\ReservationBooking;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Models\RestaurantTables;
use App\Models\CallWaiter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;
class DashboardController extends Controller
{
    protected $order_detail_route;

    public function dashboard()
    {
        $page_heading = "Vendor Dashboard";
        $users  = 0;

        $latest_orders =  $this->getOrders();

        $data = $this->getOrderStatusCount();

        $st_count = $data['data'];
        $labels = $data['labels'];
        $activeOrders = $this->getActiveOrders();
        
        $order_detail_route = $this->order_detail_route;
        $currency_code = config('global.default_currency_code');
        $tables = RestaurantTables::where("user_id", auth()->id())->where("status", 1)->orderBy("created_at", "desc")->get();
        $tableOrderCount = OrderModel::foodProductsOnly()->select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, orders.order_id as id"))
            ->leftjoin('users', 'users.id', 'orders.user_id')
            ->where('store_id', auth()->user()->id)
            ->with(['customer'])
            ->where("status", "2")
            ->where("order_from", 1)
            ->count();
            

        $driveOrderCount = OrderModel::foodProductsOnly()->select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, orders.order_id as id"))
            ->leftjoin('users', 'users.id', 'orders.user_id')
            ->where('store_id', auth()->user()->id)
            ->with(['customer'])
            ->where("status", "2")
            ->where("order_from", 2)
            ->count();

        $walkinOrderCount = OrderModel::foodProductsOnly()->select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, orders.order_id as id"))
            ->leftjoin('users', 'users.id', 'orders.user_id')
            ->where('store_id', auth()->user()->id)
            ->with(['customer'])
            ->where("status", "2")
            ->where("order_from", 3)
            ->count();

            $waiterRequests = CallWaiter::select('call_waiter.id', 'call_waiter.is_read', 'call_waiter.created_at', 
            'restaurant_tables.name as table_name')
                ->join('restaurant_tables', 'call_waiter.table_id', '=', 'restaurant_tables.id')
                ->where('call_waiter.vendor_id', Auth::user()->id)
                ->where('call_waiter.is_read', 0) 
                ->orderBy('call_waiter.created_at', 'desc')
                ->get();

        $todayOrderCount = DB::table('orders')->where(['store_id' => Auth::user()->id])->whereDate('created_at', '=', today()->toDateString())->count();
        $todayTablebookingCount = DB::table('user_table_bookings')->where(['store_id' => Auth::user()->id])->whereDate('created_at', '=', today()->toDateString())->count();
        $callWaiterCount = CallWaiter::where(['vendor_id' => Auth::user()->id, 'is_read' => 0])->whereDate('created_at', '=', today()->toDateString())->count();
        $earningsQuery = OrderModel::where(['store_id' => Auth::user()->id])->select(DB::raw('SUM(grand_total) as total, SUM(tip_amount) as total_tips, SUM(vendor_commission) as total_vendor_commission'));

        $earningsQuery = $earningsQuery->whereDate('created_at', Carbon::today());

        $earning_data = $earningsQuery->first();

        $total_vendor_commission = $earning_data->total_vendor_commission;
        $total_tips = $earning_data->total_tips ?? 0;
        $total_earnings = $total_vendor_commission ;



        return view('vendor.dashboard', compact('page_heading','waiterRequests','todayTablebookingCount','total_earnings','callWaiterCount', 'users','todayOrderCount', 'latest_orders', 'st_count', 'order_detail_route', 'labels', 'currency_code', 'tables', 'activeOrders', 'tableOrderCount', 'driveOrderCount', 'walkinOrderCount'));
    }
    public function updateNotificationRead(Request $request)
    {
        try {
            $notification = CallWaiter::where('id', $request->table_id)->first();

            if ($notification) {
                $notification->is_read = 1; // Set the flag as read
                $notification->save();

                return response()->json([
                    'status' => 'success',
                    'message' => 'Notification marked as read.'
                ]);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Notification not found.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unable to update notification.'
            ]);
        }
    }
    public function getUnreadNotificationCount(Request $request)
    {
        $unreadCount = CallWaiter::where('is_read', 0)->where('vendor_id', auth()->id())->count();
        
        return response()->json([
            'status' => 'success',
            'unreadCount' => $unreadCount
        ]);
    }

    public function downloadReceipt($order_id)
    {
        $order = Order::findOrFail($order_id); // Fetch order by ID

        $logo = public_path('admin-assets/assets/img/tapgo.png');

        $pdf = PDF::loadView('emails.order.print', compact('order', 'logo'));

        $file_name = 'Order_Receipt_' . $order->order_id . '.pdf';
        $file_path = 'receipts/' . $file_name;

        Storage::disk('public')->put($file_path, $pdf->output());

        return response()->download(storage_path("app/public/" . $file_path));
    }


    public function getActiveOrders()
    {
        $vendor_id = auth()->user()->id;
        $user_tye_id = auth()->user()->user_type_id;
        $activity_type_id = auth()->user()->activity_type_id;


            //if ($user_tye_id == AccountType::COMMERCIAL_CENTER)
                $orders = OrderModel::foodProductsOnly()
                    ->where('store_id', $vendor_id)
                    ->where("status", "2")
                    ->whereIn("order_from", [1,2, 3])
                    ->orderBy('orders.order_id', 'DESC')
                    ->get();

        return $orders;
    }

    public function getOrders()
    {
        $vendor_id = auth()->user()->id;
        $user_tye_id = auth()->user()->user_type_id;
        $activity_type_id = auth()->user()->activity_type_id;

        if ($user_tye_id == AccountType::RESERVATIONS) {
            if ($activity_type_id == ActivityType::GYM) {
                $this->order_detail_route = url('vendor/gym/subscription_details/');

                $orders = GymSubscription::select('gym_subscriptions.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name"))
                    ->leftjoin('users', 'users.id', 'gym_subscriptions.user_id')
                    ->where('store_id', $vendor_id)
                    ->with(['customer'])
                    ->orderBy('gym_subscriptions.id', 'DESC')
                    ->limit(10)->get();
            } else {
                $this->order_detail_route = url('vendor/reservation/order_details/');

                $orders = ReservationBooking::select('reservation_bookings.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, reservation_bookings.total_amount as grand_total"))
                    ->leftjoin('users', 'users.id', 'reservation_bookings.user_id')
                    ->where('vendor_id', $vendor_id)
                    ->with(['customer'])
                    ->orderBy('reservation_bookings.id', 'DESC')
                    ->limit(10)->get();
            }
        } elseif ($user_tye_id == AccountType::SERVICE_PROVIDERS) {
            $this->order_detail_route = url('vendor/service/order_details/');
            $orders = ServiceRequest::select('service_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, service_requests.total_amount as grand_total"))
                ->leftjoin('users', 'users.id', 'service_requests.user_id')
                ->where('store_id', $vendor_id)
                ->with(['customer'])
                ->orderBy('service_requests.id', 'DESC')
                ->limit(10)->get();
        } elseif ($user_tye_id == AccountType::WHOLE_SELLERS) {
            $this->order_detail_route = url('vendor/wholesale/order_details/');
            $orders = WholeSaleRequests::select('whole_sale_requests.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, whole_sale_requests.grand_total as grand_total"))
                ->leftjoin('users', 'users.id', 'whole_sale_requests.user_id')
                ->where('store_id', $vendor_id)
                ->with(['customer'])
                ->orderBy('whole_sale_requests.id', 'DESC')
                ->limit(10)->get();
        } else {
            //if ($user_tye_id == AccountType::COMMERCIAL_CENTER)
            if ($activity_type_id == ActivityType::RESTAURANTS || $activity_type_id == ActivityType::RESTAURANT) {
                $this->order_detail_route = url('vendor/food/order_details/');
                $orders = OrderModel::foodProductsOnly()->select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, orders.order_id as id"))
                    ->leftjoin('users', 'users.id', 'orders.user_id')
                    ->where('store_id', $vendor_id)
                    ->with(['customer'])
                    ->whereIn("order_from", [1,2, 3])
                    ->orderBy('orders.order_id', 'DESC')
                    ->limit(10)->get();
            } else {
                $this->order_detail_route = url('vendor/order_details/');
                $orders = OrderModel::select('orders.*', 'users.name', DB::raw("CONCAT(users.first_name,' ',users.last_name) as customer_name, orders.order_id as id"))
                    ->leftjoin('users', 'users.id', 'orders.user_id')
                    ->where('store_id', $vendor_id)
                    ->with(['customer'])
                    ->orderBy('orders.order_id', 'DESC')
                    ->limit(10)->get();
            }
        }

        return $orders;
    }

    public function getOrderStatusCount()
    {
        $vendor_id = auth()->user()->id;
        $user_tye_id = auth()->user()->user_type_id;
        $activity_type_id = auth()->user()->activity_type_id;

        if ($user_tye_id == AccountType::RESERVATIONS) {
            if ($activity_type_id == ActivityType::GYM) {
                $st_count['pending'] = GymSubscription::where('store_id', $vendor_id)->where('subscription_status', config('global.gym_status_pending'))->count();
                // $st_count['cancelled'] = GymSubscription::where('store_id', $vendor_id)->where('subscription_status', config('global.gym_status_cancelled'))->count();
                $st_count['rejected'] = GymSubscription::where('store_id', $vendor_id)->where('subscription_status', config('global.gym_status_rejected'))->count();
                $st_count['completed'] = GymSubscription::where('store_id', $vendor_id)->where('subscription_status', config('global.gym_status_completed'))->count();
            } else {
                $st_count['pending'] = ReservationBooking::where('vendor_id', $vendor_id)->where('status', config('global.booking_status_waiting_for_confirmation'))->count();
                $st_count['confirmed'] = ReservationBooking::where('vendor_id', $vendor_id)->where('status', config('global.booking_status_booking_confirmed'))->count();
                $st_count['reserved'] = ReservationBooking::where('vendor_id', $vendor_id)->where('status', config('global.booking_status_reserved'))->count();
                $st_count['completed'] = ReservationBooking::where('vendor_id', $vendor_id)->where('status', config('global.booking_status_completed'))->count();
                $st_count['rejected'] = ReservationBooking::where('vendor_id', $vendor_id)->where('status', config('global.booking_status_rejected'))->count();
                // $st_count['cancelled'] = ReservationBooking::where('vendor_id', $vendor_id)->where('status', config('global.reservation_status_cancelled'))->count();
            }
        } elseif ($user_tye_id == AccountType::SERVICE_PROVIDERS) {
            $st_count['pending'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_status_pending'))->count();
            $st_count['quote_added'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_quote_added'))->count();
            $st_count['quote_accepted'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_quote_accepted'))->count();
            $st_count['quote_rejected'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_quote_rejected'))->count();
            $st_count['service_rejected'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_status_rejected'))->count();
            $st_count['on_the_way'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_on_the_way'))->count();
            $st_count['work_started'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_work_started'))->count();
            $st_count['work_completed'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_work_completed'))->count();
            $st_count['payment_completed'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_payment_completed'))->count();
            $st_count['service_completed'] = ServiceRequest::where('store_id', $vendor_id)->where('status', config('global.service_service_completed'))->count();
        } elseif ($user_tye_id == AccountType::WHOLE_SELLERS) {
            $st_count['pending'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_status_pending'))->count();
            $st_count['accepted'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_quote_added'))->count();
            $st_count['rejected'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_status_rejected'))->count();
            $st_count['quote_accepted'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_quote_accepted'))->count();
            $st_count['quote_rejected'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_quote_rejected'))->count();
            $st_count['payment_completed'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_payment_completed'))->count();
            $st_count['on_the_way'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_on_the_way'))->count();
            $st_count['completed'] = WholeSaleRequests::where('store_id', $vendor_id)->where('request_status', config('global.wholesale_completed'))->count();
        } else {
            if ($activity_type_id == ActivityType::RESTAURANTS || $activity_type_id == ActivityType::RESTAURANT) {
                $st_count['pending'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_pending'))->count();
                $st_count['accepted'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_accepted'))->count();
                $st_count['preparing_order'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_ready_for_delivery'))->count();
                $st_count['dispatched'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_dispatched'))->count();
                $st_count['delivered'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_delivered'))->count();
                $st_count['rejected'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_rejected'))->count();
            } else {
                $st_count['pending'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_pending'))->count();
                $st_count['accepted'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_accepted'))->count();
                $st_count['ready_for_delivery'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_ready_for_delivery'))->count();
                $st_count['dispatched'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_dispatched'))->count();
                $st_count['delivered'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_delivered'))->count();
                $st_count['rejected'] = OrderModel::where('store_id', $vendor_id)->where('status', config('global.order_status_rejected'))->count();
            }
        }

        $labels = capitalizeAndRemoveAWordInArray(array_keys($st_count));

        return ['data' => $st_count, 'labels' => $labels];
    }

    public function getLastNDays($days, $format = 'd/m')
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
