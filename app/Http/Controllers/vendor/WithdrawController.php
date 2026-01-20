<?php

namespace App\Http\Controllers\vendor;

use App\Http\Controllers\Controller;
use App\Models\OrderModel;
use App\Models\ServiceRequest;
use App\Models\ReservationBooking;
use App\Models\Withdraw;
use App\Models\User;
use App\Models\ActivityType;
use App\Models\WholeSaleRequests;
use App\Models\AccountNotification;
use App\Models\GymSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use App\Exports\ExportReports;
use Maatwebsite\Excel\Facades\Excel;
use DB;

class WithdrawController extends Controller
{
    public function earningList(Request $request){
        
        $vendor_id = Auth::user()->id;
        $user = User::find($vendor_id);
        $page_heading = "Earning";
        $total_earnings = 0;
        $total_tips = 0;
        $paid_amount = Withdraw::where(['user_id'=>$vendor_id,'status'=>1])->sum('amount');
        $filter = $request->input('filter');
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $customer = $_GET['customer'] ?? '';
        $name = $_GET['name'] ?? '';
        $phone = $_GET['phone'] ?? '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        
            $list = OrderModel::with(['customer'])->Where(['store_id'=>$vendor_id]);
            // $earning_data = OrderModel::Where(['store_id'=>$vendor_id,'status'=>config('global.order_payment_completed')])->select(DB::Raw('sum(grand_total) - (sum(admin_commission)) - (sum(discount)) as total, SUM(tip_amount) as total_tips'))->get()->first();
            // $total_earnings = $earning_data->total??0;
            // $total_tips = $earning_data->total_tips ?? 0;
            $earningsQuery = OrderModel::where(['store_id' => $vendor_id])
                             ->select(DB::raw('SUM(grand_total) as total, SUM(tip_amount) as total_tips,SUM(vendor_commission) as total_vendor_commission'));
         
        

        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
            $earningsQuery = $earningsQuery->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
            $earningsQuery = $earningsQuery->whereDate('created_at', '<=', $to);
        }
        if ($name) {
            $list = $list->whereRaw("LOWER(customer_name) like '%" . strtolower($name) . "%' ");
            $earningsQuery = $earningsQuery->whereRaw("LOWER(customer_name) like ?", ['%' . strtolower($name) . '%']);
        }
        if ($phone) {
            $list = $list->whereRaw("LOWER(customer_phone) like '%" . strtolower($phone) . "%' ");
            $earningsQuery = $earningsQuery->whereRaw("LOWER(customer_phone) like ?", ['%' . strtolower($phone) . '%']);
        }

        switch ($filter) {
            case 'today':
                $list->whereDate('created_at', Carbon::today());
                $earningsQuery->whereDate('created_at', Carbon::today());
                break;

            case 'last7days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
                $earningsQuery->whereBetween('created_at', [Carbon::now()->subDays(7), Carbon::now()]);
                break;

            case 'last30days':
                $list->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()]);
                $earningsQuery->whereBetween('created_at', [Carbon::now()->subDays(30), Carbon::now()]);
                break;

            case 'last6months':
                $list->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()]);
                $earningsQuery->whereBetween('created_at', [Carbon::now()->subMonths(6), Carbon::now()]);
                break;

            case 'lastyear':
                $list->whereBetween('created_at', [Carbon::now()->subYear(), Carbon::now()]);
                $earningsQuery->whereBetween('created_at', [Carbon::now()->subYear(), Carbon::now()]);
                break;

            default:
                break; // No filter, show all orders
        }

        $list = $list->orderByDesc("created_at")->paginate(10);
        $earning_data = $earningsQuery->first();
        $total_vendor_commission = $earning_data->total_vendor_commission;
        $total_tips = $earning_data->total_tips ?? 0;
        $total_earnings = $total_vendor_commission - $total_tips;
        
        
        
        $pending_amount = $total_earnings - $paid_amount;
        return view('vendor.withdraw.earning_list',compact('page_heading','phone','name','total_tips','from','to','list','total_earnings','paid_amount','pending_amount','total_vendor_commission'));
    }
    public function earningListOld(){
        $vendor_id = Auth::user()->id;
        $page_heading = "Earning";
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $list = OrderModel::with(['customer', 'driver'])->where('store_id', $vendor_id)->where('status',6);
        $service_list = ServiceRequest::with(['customer', 'store'])->where('store_id', $vendor_id)->where('status',8);
        $service_list = $service_list->orderBy('id', 'desc')->paginate(10);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        $list = $list->orderBy('order_id', 'desc')->paginate(10);
        return view('vendor.withdraw.earning',compact('page_heading','from','to','list','service_list'));
    }

    public function submitWithdrawRequest(Request $request){
       // Create withdrawal request
    Withdraw::create([
        'user_id' => Auth::user()->id,
        'amount' => $request->amount,
        'fullname' => $request->beneficiary_name,
        'account_holder_name' => $request->account_holder_name,
        'account_no' => $request->account_no,
        'bank_name' => $request->bank_name,
        'ifsc' => strtoupper($request->ifsc), 
    ]);
    
        AccountNotification::create([
            'user_id' => Auth::user()->id,
            'title' => 'New Withdraw Request',
            'message' => auth()->user()->name . ' just sent withdraw request.',
            'type' => 1
        ]);
        return redirect()->back()->with('success','Withdraw Request submitted successfully');
    }

    public function index(Request $request){
        $vendor_id = Auth::user()->id;
        $page_heading = "Withdraw List";
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $status = $_GET['status'] ?? '';
        $list = Withdraw::where('user_id',Auth::user()->id);
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($status != '') {
            $list = $list->where('status', $status);
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('vendor.withdraw.withdraw_list',compact('page_heading','from','to','list'));
    }

    public function earningExport(Request $request)
    {
        if($request->has('service_provider')){
            $this->earningServiceProviderExport();
        }
        dd("ere");
        $vendor_id = Auth::user()->id;
        $list = OrderModel::with(['customer', 'driver'])->where('store_id', $vendor_id)->where('status',6)->get();
        $rows = array();
        $i = 1;
        foreach ($list as $key => $val) {
            $rows[$key]['i'] = $i;
            $rows[$key]['invoice_id'] = $val->invoice_id;
            $rows[$key]['user_id'] = $val->customer->name;
            $rows[$key]['total'] = $val->total;
            $rows[$key]['tax'] = $val->vat;
            $rows[$key]['discount'] = $val->discount;
            $rows[$key]['grand_total'] = $val->grand_total;
            $rows[$key]['payment_mode'] = getPaymentMode($val->payment_mode);
            $rows[$key]['status'] = order_status($val->status);
            $rows[$key]['total_qty'] = $val->total_qty;
            $rows[$key]['admin_commission'] = $val->admin_commission;
            $rows[$key]['shipping_charge'] = $val->shipping_charge;
            $rows[$key]['created_at'] = web_date_in_timezone($val->created_at,'d-M-Y h:i A');
            $rows[$key]['coupon_code'] = $val->coupon_code;
            $rows[$key]['driver_name'] = $val->driver->name;
            $rows[$key]['driver_rating'] = $val->driver_rating;
            $rows[$key]['driver_review'] = $val->driver_review;
            $rows[$key]['store_rating'] = $val->driver_review;
            $rows[$key]['store_review'] = $val->store_review;
            $i++;
        }
        $headings = [
                "#",
                "Invoice ID",
                "Customer",
                "Total",
                "Tax",
                "Discount",
                "Grand Total",
                "Payment Mode",
                "Status",
                "Total Qauntity",
                "Admin Commission",
                "Shipping Charges",
                "Date",
                "Coupon Code",
                "Driver Name",
                "Driver Rating",
                "Driver Review",
                "Store Rating",
                "Store Review",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'earning_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
    }

    public function earningServiceProviderExport()
    {
        $vendor_id = Auth::user()->id;
        $list = ServiceRequest::with(['customer', 'store'])->where('store_id', $vendor_id)->where('status',8)->get();
        $rows = array();
        $i = 1;
        foreach ($list as $key => $val) {
            $rows[$key]['i'] = $i;
            $rows[$key]['invoice_id'] = $val->service_invoice_id;
            $rows[$key]['user_id'] = $val->user->name;
            $rows[$key]['total'] = $val->amount;
            $rows[$key]['service_charges'] = $val->service_charges;
            $rows[$key]['tax'] = $val->vat;
            $rows[$key]['grand_total'] = $val->total_amount;
            $rows[$key]['payment_mode'] = $val->payment_mehtod;
            $rows[$key]['status'] = service_store_status($val->status);
            $rows[$key]['location'] = $val->location_name;
            $rows[$key]['admin_commission'] = $val->admin_commission;
            $rows[$key]['accept_note'] = $val->accept_note;
            $rows[$key]['created_at'] = web_date_in_timezone($val->created_at,'d-M-Y h:i A');
            $rows[$key]['service_date'] = $val->service_date;
            $rows[$key]['completed_on'] = $val->completed_on;
            $rows[$key]['rating'] = $val->rating;
            $rows[$key]['review'] = $val->review;
            $i++;
        }
        $headings = [
                "#",
                "Invoice ID",
                "Customer",
                "Total",
                "Serivr Charges",
                "Tax",
                "Grand Total",
                "Payment Mode",
                "Status",
                "Location",
                "Admin Commission",
                "Accept Note",
                "Created Date",
                "Service Date",
                "Completed On",
                "Rating",
                "Review",
            ];
            $coll = new ExportReports([$rows], $headings);
            $ex = Excel::download($coll, 'earning_' . date('d_m_Y_h_i_s') . '.xlsx');
            if (ob_get_length()) {
                ob_end_clean();
            }

            return $ex;
    }

}
