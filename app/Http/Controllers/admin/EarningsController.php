<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityType;
use App\Models\GymSubscription;
use App\Models\OrderModel;
use App\Models\ReservationBooking;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Models\WholeSaleRequests;
use App\Models\Withdraw;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EarningsController extends Controller
{
    public function index(Request $request){
        

        $vendor_id = $request->input('store_id');
        $user = User::findOrFail($vendor_id);
        $page_heading = "Earnings for ".$user->name;
        $total_earnings = 0;
        $paid_amount = Withdraw::where(['user_id'=>$vendor_id,'status'=>1])->sum('amount');
        $filter = $request->input('filter');
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';

        
            $list = OrderModel::with(['customer'])->Where(['store_id'=>$vendor_id])->whereIn("order_from", [1,2, 3]);
           // $earning_data = OrderModel::Where(['store_id'=>$vendor_id,'status'=>config('global.order_payment_completed')])->whereIn("order_from", [1,2, 3])->select(DB::Raw('sum(grand_total) - (sum(admin_commission) + sum(shipping_charge)) as total'))->get()->first();
            //$total_earnings = $earning_data->total??0;
            $earningsQuery = OrderModel::where(['store_id' => $vendor_id])
            ->whereIn("order_from", [1, 2, 3])
            // ->select(DB::raw('SUM(grand_total) - (SUM(admin_commission) + SUM(shipping_charge)) as total'));
            ->select(DB::raw('SUM(grand_total) as total, SUM(tip_amount) as total_tips,SUM(vendor_commission) as total_vendor_commission'));
       

        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
            $earningsQuery = $earningsQuery->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
            $earningsQuery = $earningsQuery->whereDate('created_at', '<=', $to);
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

        $list = $list->whereIn("order_from", [1,2, 3])->orderByDesc("created_at")->paginate(10);
        $earning_data = $earningsQuery->first();
        // $total_vendor_commission = $earning_data->total_vendor_commission;
        // $total_tips = $earning_data->total_tips ?? 0;
        // $total_earnings = $total_vendor_commission - $total_tips;
        // $pending_amount = $total_earnings - $paid_amount;
        $total_vendor_commission = $earning_data->total_vendor_commission;
        $total_tips = $earning_data->total_tips ?? 0;
        $total_earnings = $total_vendor_commission - $total_tips;
        
        
        
        $pending_amount = $total_earnings - $paid_amount;
        //printr($list->toArray());
        return view('admin.earnings.list',compact('page_heading','from','total_tips','total_vendor_commission','to','list','total_earnings','paid_amount','pending_amount', 'vendor_id'));
    }
}
