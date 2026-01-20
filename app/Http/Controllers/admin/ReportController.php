<?php

namespace App\Http\Controllers\admin;

use App\Exports\ExportReports;
use App\Http\Controllers\Controller;
use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\FoodCategory;
use App\Models\FoodProduct;
use App\Models\GymSubscription;
use App\Models\OrderModel;
use App\Models\ReservationBooking;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\VendorModel;
use App\Models\UserTableBookings;
use App\Models\WholesaleOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{

    public function vendors(REQUEST $request)
    {
        if (!get_user_permission('vendor_reports', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Vendors";
        $from_date = $request->from_date;
        $to_date = $request->to_date;
        $activity_id = $request->activity_id;
        $roles = $request->user_type_ids ?? [1];
        $list = User::where(['users.deleted' => 0])->whereIn('user_type_id', $roles)->with('activityType')->orderBy('id', 'desc');
        
        if ($from_date != '') {
            $list = $list->where('created_at', '>=', gmdate('Y-m-d H:i:s', strtotime($from_date . ' 00:00:00')));
        }
        if ($to_date != '') {
            $list = $list->where('created_at', '<=', gmdate('Y-m-d H:i:s', strtotime($to_date . ' 23:59:59')));
        }
        if (!empty($activity_id)) {
            $list->where('activity_type_id', $activity_id);
        }

        if ($request->excel != 'Export') {
            $list = $list->paginate(10);
            $account_types = AccountType::where('deleted', 0)->where('name','!=','Individuals')->get();
            $activity_types = ActivityType::where([
                //'account_id' => AccountType::COMMERCIAL_CENTER,
                'deleted' => '0',
                //'id'         => 12
            ])->orderBy('name', 'asc')->get();
            $user_type_ids = $request->user_type_ids ?? [];
            return view('admin.reports.vendor_list', compact('page_heading','activity_id','activity_types', 'list', 'from_date', 'to_date', 'account_types', 'user_type_ids'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $val) {
                $rows[$key]['i'] = $i;
                $rows[$key]['name'] = $val->name??'Not Available';
                $rows[$key]['email'] = $val->email;
                $rows[$key]['phone'] = ($val->dial_code != '') ? $val->dial_code . ' ' . $val->phone : '-';
                $rows[$key]['about_me'] = $val->about_me??'Not Available';
                $rows[$key]['commercial_reg_no'] = $val->commercial_reg_no?? 'Not Available';
                $rows[$key]['country'] = $val->country->name?? 'Not Available';
                $rows[$key]['state'] = $val->state->name?? 'Not Available';
                $rows[$key]['city'] = $val->city->name?? 'Not Available';
                $rows[$key]['created_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');

                $i++;
            }
            $headings = [
                "#",
                "Name",
                "Email",
                "Mobile",
                "About Store",
                "Commercial Registration Number",
                "Country",
                "State",
                "City",
                "Created Date",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'vendors_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }


    public function foodReport(Request $request){
        $page_heading = "Foods";
        $category_ids[0] = $request->category;
        $category = $request->category;
        // $store = isset($_GET['store']) ? $_GET['store'] : '';
        // $vendor = isset($_GET['vendor']) ? $_GET['vendor'] : '';
        // $params['from'] = $from;
        // $params['to'] = $to;
        // $params['store'] = $store;
        // $params['vendor'] = $vendor;

        // if ($store_id != null) {
        //     $params['store_id'] = $store_id;
        // }

        $foodProducts = FoodProduct::query();

        if ($request->filled('store_id')) {
            $foodProducts->where('store_id', $request->store_id);
        }
        $seller_type = isset($_GET['seller_type']) && $_GET['seller_type']!="" ? $_GET['seller_type'] : "";
        if($seller_type != ""){
            $params['store_id'] = $seller_type;

        }

        if ($request->filled('category')) {
            $foodProducts->whereHas('food_category_products', function ($query) use ($request) {
                $query->where('food_category_id', $request->category);
            });
        }

        if ($request->filled('search_key')) {
            $filter['food_products.product_name'] = ['ilike', '%' . $request->search_key . '%'];
        }
        // if (isset($activity_type) && $activity_type != '') {
        // $foodProducts = $foodProducts->where('activity_id',$activity_type);
        // }
        $selected_store = $request->selected_store;
        if (isset($selected_store) && $selected_store != '') {
            $foodProducts = $foodProducts->where('store_id',$selected_store);
        }

        $list = $foodProducts->orderBy("id", "desc");

        $stores = \App\Models\Stores::where("active",1)->get();
        //$stores = User::select('id', 'name as store_name','activity_type_id')->Where(['deleted' => 0, 'active' => 1])->get();

        $parent_categories_list = $parent_categories = FoodCategory::where(['deleted' => 0, 'active' => 1, 'parent_id' => 0])->get()->toArray();
        $parent_categories_list = FoodCategory::where(['deleted' => 0, 'active' => 1])->where('parent_id', '!=', 0)->get()->toArray();

        $parent_categories = array_column($parent_categories, 'name', 'id');
        asort($parent_categories);
        $category_list = $parent_categories;

        $sub_categories = [];
        foreach ($parent_categories_list as $row) {
            $sub_categories[$row['parent_id']][$row['id']] = $row['name'];
        }
        $sub_category_list = $sub_categories;
       // $stores = VendorModel::select('id', 'name as store_name')->Where(['deleted' => 0, 'active' => 1 , 'role' => 2])->get();
        $stores = VendorModel::select(
            '*',
            'users.name as store_name',
            'users.activity_type_id as activity_type_id',
            'industry_types.name as industry',
            'users.active as active',
            'users.id as id',
            'users.updated_at as updated_at',
            'users.created_at as created_at'
        )
        ->with('activityType')
        ->leftJoin('vendor_details', 'vendor_details.user_id', '=', 'users.id')
        ->leftJoin('industry_types', 'industry_types.id', '=', 'vendor_details.industry_type')
        ->leftJoin('user_account_types', 'user_account_types.user_id', '=', 'users.id')
        ->where([
            'users.deleted' => 0,
            'users.active' => 1,
            'users.role' => 2
        ])
        ->orderBy('users.id', 'desc')
        ->get();
    
        if ($request->excel != 'Export') {
            $list = $list->paginate(10);
            return view('admin.reports.foods', compact('page_heading', 'list', 'sub_category_list', 'stores'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $val) {
                $rows[$key]['i'] = $i;
                $rows[$key]['name'] = $val->product_name??'Not Available';
                $category = '';
                foreach($val->foodCategories as $index=>$cat) {
                    $category.=($index!=0?', ':'').$cat->name;
                }

                $rows[$key]['categories'] = $category?? 'Not Available';
                $rows[$key]['phone'] = $val->store->name??'Not Available';
                $rows[$key]['created_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');

                $i++;
            }
            $headings = [
                "#",
                "Food Name",
                "Categories",
                "Restaurant Name",
                "Created Date",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'foods_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }

    }


    public function tableBookingReport(Request $request){
        $page_heading = "Table Booking Report";
        $filter = $request->query('filter');
        $vendor_id = $request->query('store_id');
        $page_heading = "Table Bookings";
        $order_id = $_GET['invoice_id'] ?? '';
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
        if ($request->excel != 'Export') {

            $list = $list->orderBy('booking_date', 'desc')->paginate(10);
            return view('admin.reports.table-booking', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'vendor_id'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $item) {

                $rows[$key]['i']        = $i;
                $rows[$key]['invoice']  = $item->invoice_id;
                $rows[$key]['name']     = $item->customer_name??'Not Available';
                $rows[$key]['phone']    = $item->customer_phone??'Not Available';
                $rows[$key]['email']    = $item->customer_email?? 'Not Available';
                $rows[$key]['position'] = $item->table_possition->position_name??'Not Available';
                $rows[$key]['vendor']   = $item->store->name??'Not Available';
                $rows[$key]['slot'] = web_date_in_timezone($item->booking_date, 'd M Y') . ", " . date('h:i', strtotime($item->booking_from)) . " - " . date('h:i', strtotime($item->booking_to));
               // $rows[$key]['slot']     = web_date_in_timezone($item->booking_date,'d M Y').", ". web_date_in_timezone($item->booking_from,'h:i')." - ". web_date_in_timezone($item->booking_to, 'h:i');
                $rows[$key]['status']   = get_table_booking_status_text($item->booking_status);
                $rows[$key]['order_date'] = web_date_in_timezone($item->created_at,'d-M-Y h:i A');
                $i++;
            }
            $headings = [
                "#",
                "Order No",
                "Name",
                "Mobile Number",
                "Email",
                "Position",
                "Restaurant Name",
                "Slot",
                "Status",
                "Order Date"
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'table_booking_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }

    }

    public function walkInOrderReport(Request $request)
    {
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0])->get();
        $page_heading = "Walk-In Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $activity_id = $_GET['activity_id'] ?? '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(orders.customer_name) like '%" . strtolower($name) . "%' ");
        }
        if ($activity_id) {
            $list = $list->where('u1.activity_type_id',$activity_id);
        }
        if ($invoice_id) {
            $list = $list->whereRaw("LOWER(orders.invoice_id) like '%" . strtolower($invoice_id) . "%' ");
        }

        if ($from) {
            $list = $list->whereDate('orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('orders.created_at', '<=', $to . ' 23:59:59');
        }
        $list->where("order_from", 3);
        if ($request->excel != 'Export') {

            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('admin.reports.walk-in-orders', compact('page_heading','activity_id', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalAdminCommission = 0;
            $totalRestaurantCommission = 0;
            $totalGatewayCommission = 0;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id'] = ($val->invoice_id) ?? 'Not Available';
                $rows[$key]['vendor'] = $val->vendor ?? 'Not Available';
                $rows[$key]['customer_name'] = $val->customer_name??"Not Available";
                $rows[$key]['customer_phone'] = $val->customer_phone??"Not Available";
                $rows[$key]['total'] = $val->total;
                $rows[$key]['admin_commission'] = $val->admin_commission;
                $rows[$key]['restaurant_commission'] = $val->vendor_commission;
                $rows[$key]['gateway_commission'] = $val->gateway_commission;
                $rows[$key]['mode'] = getPaymentMode($val->payment_mode) ;
                $totalPaid += $val->total;
                $totalAdminCommission += $val->admin_commission;
                $totalRestaurantCommission += $val->vendor_commission;
                $totalGatewayCommission += $val->gateway_commission;

                $i++;
            }
            $rows[] = [
                'i' => '',  // Empty column for serial number
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer_name' => '',
                'customer_phone' => 'Total Customer Paid',
                'total' => $totalPaid, // Total customer paid
                'admin_commission' => $totalAdminCommission, // Total admin commission
                'restaurant_commission' => $totalRestaurantCommission, // Total restaurant commission
                'gateway_commission' => $totalGatewayCommission, // Total gateway commission
                'mode' => ''
            ];
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Restaurant & Cafe",
                "Customer Name",
                "Phone Number",
                "Total",
                "Admin Commission",
                "Restaurant Commission",
                "Gateway Commission",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'walk_in_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }

    public function driveThroughOrderReport(Request $request)
    {
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0,])->get();
        $page_heading = "Drive Through Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $activity_id = $_GET['activity_id'] ?? '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(orders.customer_name) like '%" . strtolower($name) . "%' ");
        }
        if ($invoice_id) {
            $list = $list->whereRaw("LOWER(orders.invoice_id) like '%" . strtolower($invoice_id) . "%' ");
        }
        if ($activity_id) {
            $list = $list->where('u1.activity_type_id',$activity_id);
        }

        if ($from) {
            $list = $list->whereDate('orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('orders.created_at', '<=', $to . ' 23:59:59');
        }
        $list->where("order_from", 2);
        if ($request->excel != 'Export') {

            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('admin.reports.drive-through-orders', compact('page_heading','activity_id', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalAdminCommission = 0;
            $totalRestaurantCommission = 0;
            $totalGatewayCommission = 0;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id'] = ($val->invoice_id) ?? 'Not Available';
                $rows[$key]['vendor'] = $val->vendor ?? 'Not Available';
                $rows[$key]['customer_name'] = $val->customer_name??"Not Available";
                $rows[$key]['customer_phone'] = $val->customer_phone??"Not Available";
                $rows[$key]['vehicle_details'] = $val->drive?$val->drive->brand->name.", ".$val->drive->category.", ".$val->drive->plate_number:"Not Available";
                $rows[$key]['total'] = $val->total;
                $rows[$key]['admin_commission'] = $val->admin_commission;
                $rows[$key]['restaurant_commission'] = $val->vendor_commission;
                $rows[$key]['gateway_commission'] = $val->gateway_commission;
                $rows[$key]['mode'] = getPaymentMode($val->payment_mode) ;

                $totalPaid += $val->total;
                $totalAdminCommission += $val->admin_commission;
                $totalRestaurantCommission += $val->vendor_commission;
                $totalGatewayCommission += $val->gateway_commission;

                $i++;
            }
            $rows[] = [
                'i' => '',  // Empty column for serial number
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer_name' => '',
                'customer_phone' => '',
                'vehicle_details' => 'Total Customer Paid',
                'total' => $totalPaid, // Total customer paid
                'admin_commission' => $totalAdminCommission, // Total admin commission
                'restaurant_commission' => $totalRestaurantCommission, // Total restaurant commission
                'gateway_commission' => $totalGatewayCommission, // Total gateway commission
                'mode' => ''
            ];
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Restaurant & Cafe",
                "Customer Name",
                "Phone Number",
                "Vehicle Details",
                "Total",
                "Admin Commission",
                "Restaurant Commission",
                "Gateway Commission",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'drive_through_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }


    public function tableOrderReport(Request $request)
    {
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0])->get();
        $page_heading = "Table Order Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $activity_id = $_GET['activity_id'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(orders.customer_name) like '%" . strtolower($name) . "%' ");
        }
        if ($activity_id) {
            $list = $list->where('u1.activity_type_id',$activity_id);
        }
        if ($invoice_id) {
            $list = $list->whereRaw("LOWER(orders.invoice_id) like '%" . strtolower($invoice_id) . "%' ");
        }

        if ($from) {
            $list = $list->whereDate('orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('orders.created_at', '<=', $to . ' 23:59:59');
        }
        $list->where("order_from", 1);
        if ($request->excel != 'Export') {

            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('admin.reports.table-orders', compact('page_heading', 'list','activity_id', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalAdminCommission = 0;
            $totalRestaurantCommission = 0;
            $totalGatewayCommission = 0;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id'] = ($val->invoice_id) ?? 'Not Available';
                $rows[$key]['vendor'] = $val->vendor ?? 'Not Available';
                $rows[$key]['customer_name'] = $val->customer_name??"Not Available";
                $rows[$key]['customer_phone'] = $val->customer_phone??"Not Available";
                $rows[$key]['table_name']     = $val->restaurantTable->name;
                $rows[$key]['total'] = $val->total;
                $rows[$key]['admin_commission'] = $val->admin_commission;
                $rows[$key]['restaurant_commission'] = $val->vendor_commission;
                $rows[$key]['gateway_commission'] = $val->gateway_commission;
                $rows[$key]['mode'] = getPaymentMode($val->payment_mode) ;

                $totalPaid += $val->total;
                $totalAdminCommission += $val->admin_commission;
                $totalRestaurantCommission += $val->vendor_commission;
                $totalGatewayCommission += $val->gateway_commission;

                $i++;
            }
            $rows[] = [
                'i' => '',  
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer_name' => '',
                'customer_phone' => '',
                'table_name' => 'Total Customer Paid',
                'total' => $totalPaid,
                'admin_commission' => $totalAdminCommission,
                'restaurant_commission' => $totalRestaurantCommission,
                'gateway_commission' => $totalGatewayCommission,
                'mode' => ''
            ];
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Restaurant & Cafe",
                "Customer Name",
                "Phone Number",
                "Table Name",
                "Total",
                "Admin Commission",
                "Restaurant Commission",
                "Gateway Commission",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'table_order_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }


    public function gatewayCommissionReport(Request $request)
    {

        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0])->get();
        $page_heading = "Gateway Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(orders.customer_name) like '%" . strtolower($name) . "%' ");
        }
        if ($invoice_id) {
            $list = $list->whereRaw("LOWER(orders.invoice_id) like '%" . strtolower($invoice_id) . "%' ");
        }

        if ($from) {
            $list = $list->whereDate('orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('orders.created_at', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('admin.reports.gateway-commission', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalGatewayCommission = 0;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id'] = ($val->invoice_id) ?? 'Not Available';
                $rows[$key]['vendor'] = $val->vendor ?? 'Not Available';
                $rows[$key]['customer'] = ($val->customer_name) ?? 'Not Available';
                $rows[$key]['total'] = $val->grand_total;
                $rows[$key]['grand_total'] = $val->grand_total;
                $rows[$key]['admin_commission'] = ($val->gateway_commission) ?? 0.00;
                $rows[$key]['type'] = $val->order_from ==1?'Table Order':($val->order_from==2?'Drive Through':'Walk-In');
                $rows[$key]['mode'] = $mode;
                $totalPaid += $val->grand_total;
                $totalGatewayCommission += ($val->gateway_commission) ?? 0.00;

                $i++;
            }

            $rows[] = [
                'i' => '',  // Empty column for serial number
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer' => 'Total Customer Paid', // Label for total row
                'total' => '',
                'grand_total' => $totalPaid, // Total customer paid
                'admin_commission' => $totalGatewayCommission, // Total gateway commission
                'type' => '',
                'mode' => ''
            ];
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Restaurant Name",
                "Customer",
                "Total",
                "Grand Total",
                "Gateway Commission",
                "Type",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'gateway_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }
    public function restaurantCommissionReport(Request $request)
    {

        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0])->get();
        $page_heading = "Restaurant Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(orders.customer_name) like '%" . strtolower($name) . "%' ");
        }
        if ($invoice_id) {
            $list = $list->whereRaw("LOWER(orders.invoice_id) like '%" . strtolower($invoice_id) . "%' ");
        }

        if ($from) {
            $list = $list->whereDate('orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('orders.created_at', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('admin.reports.restaurant-commission', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalRestaurantCommission = 0;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id'] = ($val->invoice_id) ?? 'Not Available';
                $rows[$key]['vendor'] = $val->vendor ?? 'Not Available';
                $rows[$key]['customer'] = ($val->customer_name) ?? 'Not Available';
                $rows[$key]['total'] = $val->grand_total;
                $rows[$key]['grand_total'] = $val->grand_total;
                $rows[$key]['admin_commission'] = ($val->vendor_commission) ?? 0.00;
                $rows[$key]['type'] = $val->order_from ==1?'Table Order':($val->order_from==2?'Drive Through':'Walk-In');
                $rows[$key]['mode'] = $mode;
                $totalPaid += $val->grand_total;
                $totalRestaurantCommission += ($val->vendor_commission) ?? 0.00;

                $i++;
            }
            $rows[] = [
                'i' => '',  // Empty column for serial number
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer' => 'Total Customer Paid', // Label for total row
                'total' => '',
                'grand_total' => $totalPaid, // Total customer paid
                'admin_commission' => $totalRestaurantCommission, // Total restaurant commission
                'type' => '',
                'mode' => ''
            ];
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Restaurant Name",
                "Customer",
                "Total",
                "Grand Total",
                "Restaurant Commission",
                "Type",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'restaurant_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }

    public function order_commission(Request $request)
    {
        if (!get_user_permission('order_commission_report', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0])->get();
        $page_heading = "Admin Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(orders.customer_name) like '%" . strtolower($name) . "%' ");
        }
        if ($invoice_id) {
            $list = $list->whereRaw("LOWER(orders.invoice_id) like '%" . strtolower($invoice_id) . "%' ");
        }

        if ($from) {
            $list = $list->whereDate('orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('orders.created_at', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('admin.reports.orders', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalAdminCommission = 0;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id'] = ($val->invoice_id) ?? '-';
                $rows[$key]['vendor'] = $val->vendor ?? '-';
                $rows[$key]['customer'] = ($val->customer_name) ?? '-';
                $rows[$key]['total'] = $val->grand_total;
                $rows[$key]['admin_commission'] = ($val->admin_commission) ?? 0;
                $rows[$key]['type'] = $val->getTypeText();
                $rows[$key]['mode'] = $mode;
                
                $totalPaid += $val->grand_total;
                $totalAdminCommission += $val->admin_commission;

                $i++;
            }
            $rows[] = [
                'i' => '',  
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer' => 'Total Customer Paid', 
                'total' => $totalPaid, 
                'admin_commission' => $totalAdminCommission, 
                'type' => '',
                'mode' => ''
            ];
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Vendor",
                "Customer",
                "Total",
                "Admin Commission",
                "Type",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'admin_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }

    public function wholesaleCommission(Request $request)
    {
        if (!get_user_permission('wholesale_commission_report', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Wholesale Commission Report";
        $order_id = $_GET['order_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';

        $list = WholesaleOrder::select('wholesale_orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'wholesale_orders.vendor_id')
            ->leftjoin('users as u2', 'u2.id', 'wholesale_orders.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("u1.name like '%" . $vendor_name . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("u2.name like '%" . $name . "%' ");
        }
        if ($order_id) {
            $list = $list->where('wholesale_orders.order_number', 'like', '%' . $order_id . '%');
        }

        if ($from) {
            $list = $list->whereDate('wholesale_orders.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('wholesale_orders.created_at', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('wholesale_orders.id', 'DESC')->paginate(10);
            return view('admin.reports.wholesale_commission', compact('page_heading', 'list', 'order_id', 'name', 'from', 'to', 'vendor', 'vendor_name'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_method == 1) {
                    $mode = "Wallet";
                }
                if ($val->payment_method == 2) {
                    $mode = "Card";
                }
                if ($val->payment_method == 3) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->id;

                $rows[$key]['order_number'] = ($val->order_number) ?? '-';
                $rows[$key]['vendor'] = $val->vendor ?? '-';
                $rows[$key]['customer'] = ($val->customer) ?? '-';
                $rows[$key]['total'] = $val->total_amount;
                $rows[$key]['admin_commission'] = ($val->admin_commission) ?? 0;
                $rows[$key]['mode'] = $mode;
                $rows[$key]['booking_date'] = web_date_in_timezone($val->booking_date, 'd-M-Y h:i A');

                $i++;
            }
            $headings = [
                "#",
                "Order No",
                "Invoice ID",
                "Vendor",
                "Customer",
                "Total",
                "Admin Commission",
                "Payment Mode",
                "Order Date",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'admin_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }

    public function reservation_commission(Request $request)
    {
        if (!get_user_permission('reservation_commission_report', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Reservation Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';

        $list = ReservationBooking::select('reservation_bookings.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'reservation_bookings.vendor_id')
            ->leftjoin('users as u2', 'u2.id', 'reservation_bookings.user_id')
            ->with('activity_type');
        if ($vendor_name) {
            $list = $list->whereRaw("u1.name like '%" . $vendor_name . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("u2.name like '%" . $name . "%' ");
        }
        if ($invoice_id) {
            $list = $list->where('reservation_bookings.booking_id', 'like', '%' . $invoice_id . '%');
        }

        if ($from) {
            $list = $list->whereDate('reservation_bookings.start_date_time', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('reservation_bookings.start_date_time', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('reservation_bookings.id', 'DESC')->paginate(10);
            return view('admin.reports.reservation', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_mode == PAYMENT_TYPE_WALLET) {
                    $mode = "Wallet";
                }
                if ($val->payment_mode == PAYMENT_TYPE_CARD) {
                    $mode = "Card";
                }
                if ($val->payment_mode == PAYMENT_TYPE_APPLE_PAY) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no'] = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->id;
                $rows[$key]['invoice_id'] = ($val->booking_id) ?? '-';
                $rows[$key]['vendor'] = $val->vendor ?? '-';
                $rows[$key]['customer'] = ($val->customer) ?? '-';
                $rows[$key]['total'] = $val->total_amount;
                $rows[$key]['admin_commission'] = ($val->admin_commission) ?? 0;
                $rows[$key]['type'] =  $val->activity_type->name;
                $rows[$key]['mode'] = $mode;

                $i++;
            }
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Vendor",
                "Customer",
                "Total",
                "Admin Commission",
                "Type",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'admin_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }

    public function subscription_commission(Request $request)
    {
        if (!get_user_permission('subscription_commission_report', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Subscription Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';

        $list = GymSubscription::select('gym_subscriptions.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'gym_subscriptions.store_id')
            ->leftjoin('users as u2', 'u2.id', 'gym_subscriptions.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("u1.name like '%" . $vendor_name . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("u2.name like '%" . $name . "%' ");
        }
        if ($invoice_id) {
            $list = $list->where('gym_subscriptions.subscription_invoice_id', 'like', '%' . $invoice_id . '%');
        }

        if ($from) {
            $list = $list->whereDate('gym_subscriptions.created_at', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('gym_subscriptions.created_at', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('gym_subscriptions.id', 'DESC')->paginate(10);
            return view('admin.reports.subscription', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $val) {
                // $mode = '-';
                // if ($val->payment_mode == 1) {
                //     $mode = "Wallet";
                // }
                // if ($val->payment_mode == 2) {
                //     $mode = "Card";
                // }
                // if ($val->payment_mode == 3) {
                //     $mode = "Apple Pay";
                // }

                $rows[$key]['i'] = $i;
                $rows[$key]['sub_title'] = $val->subscription_title;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['end_date'] = web_date_in_timezone($val->subscription_end_date, 'd-M-Y');
                $rows[$key]['invoice_id'] = ($val->subscription_invoice_id) ?? '-';
                $rows[$key]['vendor'] = $val->vendor ?? '-';
                $rows[$key]['customer'] = ($val->customer) ?? '-';
                $rows[$key]['total'] = $val->grand_total;
                $rows[$key]['admin_commission'] = ($val->admin_commission) ?? 0;
                // $rows[$key]['mode'] = $mode;

                $i++;
            }
            $headings = [
                "#",
                "Subscription Title",
                "Subscription Date",
                "End Date",
                "Invoice ID",
                "Vendor",
                "Customer",
                "Total",
                "Admin Commission",
                // "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'admin_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }

    public function service_commission(Request $request)
    {
        if (!get_user_permission('service_request_commission', 'r')) {
            return redirect()->route('admin.restricted_page');
        }
        $page_heading = "Service Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = \request()->get('vendor');
        $vendor_name = $_GET['vendor_name'] ?? '';

        $list = ServiceRequest::select('service_requests.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'service_requests.store_id')
            ->leftjoin('users as u2', 'u2.id', 'service_requests.user_id');
        if ($vendor_name) {
            $list = $list->whereRaw("u1.name like '%" . $vendor_name . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("u2.name like '%" . $name . "%' ");
        }
        if ($invoice_id) {
            $list = $list->where('service_requests.service_invoice_id', 'like', '%' . $invoice_id . '%');
        }

        if ($from) {
            $list = $list->whereDate('service_requests.service_date', '>=', $from . ' 00:00:00');
        }
        if ($to) {
            $list = $list->where('service_requests.service_date', '<=', $to . ' 23:59:59');
        }
        if ($request->excel != 'Export') {
            $list = $list->orderBy('service_requests.id', 'DESC')->paginate(10);
            return view('admin.reports.service', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            foreach ($list as $key => $val) {
                $mode = '-';
                if ($val->payment_method == 1) {
                    $mode = "Wallet";
                }
                if ($val->payment_method == 2) {
                    $mode = "Card";
                }
                if ($val->payment_method == 3) {
                    $mode = "Apple Pay";
                }

                $rows[$key]['i'] = $i;
                $rows[$key]['order_date'] = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['service_date'] = web_date_in_timezone($val->service_date, 'd-M-Y');
                $rows[$key]['invoice_id'] = ($val->service_invoice_id) ?? '-';
                $rows[$key]['vendor'] = $val->vendor ?? '-';
                $rows[$key]['customer'] = ($val->customer) ?? '-';
                $rows[$key]['total'] = $val->total_amount;
                $rows[$key]['admin_commission'] = ($val->admin_commission) ?? 0;
                $rows[$key]['mode'] = $mode;

                $i++;
            }
            $headings = [
                "#",
                "Order Date",
                "Service Date",
                "Invoice ID",
                "Vendor",
                "Customer",
                "Total",
                "Admin Commission",
                "Payment Mode",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'admin_commission_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
        }
    }
}
