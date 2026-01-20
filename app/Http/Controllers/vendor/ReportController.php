<?php

namespace App\Http\Controllers\vendor;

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
use App\Models\UserTableBookings;
use App\Models\WholesaleOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

class ReportController extends Controller
{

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
        $foodProducts->where('store_id', auth()->user()->id);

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
        $stores = User::select('id', 'name as store_name')->Where(['deleted' => 0, 'active' => 1, 'user_type_id' => AccountType::COMMERCIAL_CENTER,'activity_type_id'=>12])->get();
        if ($request->excel != 'Export') {
            $list = $list->paginate(10);
            return view('vendor.reports.foods', compact('page_heading', 'list', 'sub_category_list', 'stores'));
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
        $list->where("store_id", auth()->user()->id);
        if ($request->excel != 'Export') {

            $list = $list->orderBy('booking_date', 'desc')->paginate(10);
            return view('vendor.reports.table-booking', compact('page_heading', 'order_id', 'list', 'name', 'customer', 'from', 'to', 'vendor_name', 'vendor', 'vendor_id'));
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
                //$rows[$key]['slot']     = web_date_in_timezone($item->booking_date,'d M Y').", ". web_date_in_timezone($item->booking_from,'h:i')." - ". web_date_in_timezone($item->booking_to, 'h:i');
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
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $page_heading = "Walk-In Report";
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
        $list->where("store_id", auth()->user()->id);
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(customer_name) like '%" . strtolower($name) . "%' ");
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
            return view('vendor.reports.walk-in-orders', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalEarnings = 0;
            $totalTips = 0;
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
                $rows[$key]['earning'] = $val->vendor_commission;
                $rows[$key]['tip'] = $val->tip_amount;
                $rows[$key]['mode'] = getPaymentMode($val->payment_mode) ;
                $totalPaid += $val->total;
                $totalEarnings += $val->vendor_commission;
                $totalTips += $val->tip_amount;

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
                'earning' => $totalEarnings, // Total earnings
                'tip' => $totalTips, // Total tips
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
                "Earning",
                "Tip",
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
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $page_heading = "Drive Through Report";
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
        $list->where("store_id", auth()->user()->id);
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(customer_name) like '%" . strtolower($name) . "%' ");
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
        $list->where("order_from", 2);
        if ($request->excel != 'Export') {

            $list = $list->orderBy('orders.order_id', 'DESC')->paginate(10);
            return view('vendor.reports.drive-through-orders', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalEarnings = 0;
            $totalTips = 0;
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
                $rows[$key]['earning'] = $val->vendor_commission;
                $rows[$key]['tip'] = $val->tip_amount;
                $rows[$key]['mode'] = getPaymentMode($val->payment_mode) ;
                $totalPaid += $val->total;
                $totalEarnings += $val->vendor_commission;
                $totalTips += $val->tip_amount;

                $i++;
            }
            $rows[] = [
                'i' => '',  // Empty column for serial number
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer_name' => 'Total Customer Paid', // Label for total row
                'customer_phone' => '',
                'vehicle_details' => '',
                'total' => $totalPaid, // Total customer paid
                'earning' => $totalEarnings, // Total earnings
                'tip' => $totalTips, // Total tips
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
                "Earning",
                "Tip",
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
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $page_heading = "Table Order Report";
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
        $list->where("store_id", auth()->user()->id);
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(customer_name) like '%" . strtolower($name) . "%' ");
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
            return view('vendor.reports.table-orders', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
        } else {
            $list = $list->get();
            $rows = array();
            $i = 1;
            $totalPaid = 0;
            $totalEarnings = 0;
            $totalTips = 0;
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
                $rows[$key]['earning'] = $val->vendor_commission;
                $rows[$key]['tip'] = $val->tip_amount;
                $rows[$key]['mode'] = getPaymentMode($val->payment_mode) ;
                $totalPaid += $val->total;
                $totalEarnings += $val->vendor_commission;
                $totalTips += $val->tip_amount;

                $i++;
            }
            $rows[] = [
                'i' => '',  // Empty column for serial number
                'order_date' => '',
                'ord_no' => '',
                'invoice_id' => '',
                'vendor' => '',
                'customer_name' => 'Total Customer Paid', // Label for total row
                'customer_phone' => '',
                'table_name' => '',
                'total' => $totalPaid, // Total customer paid
                'earning' => $totalEarnings, // Total earnings
                'tip' => $totalTips, // Total tips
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
                "Earning",
                "Tip",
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



    public function restaurantCommissionReport(Request $request)
    {

        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $page_heading = "Restaurant Commission Report";
        $invoice_id = $_GET['invoice_id'] ?? '';
        $name = $_GET['name'] ?? '';
        $customer = $_GET['customer'] ?? '';
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $vendor = auth()->user()->id;
        $vendor_name = $_GET['vendor_name'] ?? '';
        $list = OrderModel::select('orders.*', 'u1.name as vendor', 'u2.name as customer')
            ->leftjoin('users as u1', 'u1.id', 'orders.store_id')
            ->leftjoin('users as u2', 'u2.id', 'orders.user_id');
        $list->where("store_id", $vendor);
        if ($vendor_name) {
            $list = $list->whereRaw("LOWER(u1.name) like '%" . strtolower($vendor_name) . "%' ");
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(customer_name) like '%" . strtolower($name) . "%' ");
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
            return view('vendor.reports.restaurant-commission', compact('page_heading', 'list', 'invoice_id', 'name', 'from', 'to', 'vendor', 'vendor_name','activity_types'));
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

                $rows[$key]['i']                = $i;
                $rows[$key]['order_date']       = web_date_in_timezone($val->created_at, 'd-M-Y h:i A');
                $rows[$key]['ord_no']           = config('global.order_prefix') . date(date('Ymd', strtotime($val->created_at))) . $val->order_id;
                $rows[$key]['invoice_id']       = ($val->invoice_id) ?? 'Not Available';
                $rows[$key]['vendor']           = $val->vendor ?? 'Not Available';
                $rows[$key]['customer']         = ($val->customer_name) ?? 'Not Available';
                $rows[$key]['phone']            = ($val->customer_phone) ?? 'Not Available';
                $rows[$key]['total']            = $val->total;
                $rows[$key]['grand_total']      = $val->grand_total;
                $rows[$key]['admin_commission'] = ($val->vendor_commission) ?? 0.00;
                $rows[$key]['type']             = $val->order_from ==1?'Table Order':($val->order_from==2?'Drive Through':'Walk-In');
                $rows[$key]['mode']             = $mode;

                $i++;
            }
            $headings = [
                "#",
                "Order Date",
                "Order No",
                "Invoice ID",
                "Restaurant Name",
                "Customer Name",
                "Phone Number",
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

}
