<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\AccountType;
use App\Models\ActivityType;
use App\Models\Withdraw;
use App\Models\User;
use App\Models\DriverWithDrawRequests;
use Kreait\Firebase\Contract\Database;
use Illuminate\Http\Request;

class WithdrawRequest extends Controller
{
    
    public function index(){
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $status = $_GET['status'] ?? '';
        $vendor_name = $_GET['vendor_name'] ?? '';
        $account_types = AccountType::select('id','name as account_name')->where(['deleted' => 0])->get();
        $activity_types = ActivityType::select('id', 'name as activity_name')->where(['deleted' => 0, 'account_id' => AccountType::COMMERCIAL_CENTER])->get();
        $list = Withdraw::select('*');
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($status != '') {
            $list = $list->where('status', $status);
        }
        if ($vendor_name != '') {
            $list = $list->whereHas('user', function ($query)  use ($vendor_name){
                $query->where('name','ilike', '%' . $vendor_name . '%');
            });
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.withdraw.list',compact('list','from','to','account_types','activity_types'));
    }

    public function updateWithdrawRequest(Request $request){
        if($request->has('reason')){
            Withdraw::where('id',$request->withdraw_request_id)->update([
                'status' => 2,
                'reason' => $request->reason,
            ]);
            return redirect()->back()->with('success','Withdraw request updated successfully');
        }
        else{
        Withdraw::where('id',$request->withdraw_request_id)->update([
            'status' => 1
        ]);
            return redirect()->back()->with('success','Withdraw request updated successfully');
        }
    }

    public function approveRequest($id){
        Withdraw::where('id',$id)->update([
            'status' => 1
        ]);
            return redirect()->back()->with('success','Withdraw request updated successfully');
    }

	public function getAccountActivity(Request $request){
        $activity_type_id = $request->account_id;
        $stores = ActivityType::where('account_id',$activity_type_id)->get();
		$html = view("admin.withdraw.activity_option", compact('stores'))->render();
		return response()->json(['html' => $html],200);
    }

    public function driver_list(){
        $from = !empty($_GET['from']) ? date('Y-m-d', strtotime($_GET['from'])) : '';
        $to = !empty($_GET['to']) ? date('Y-m-d', strtotime($_GET['to'])) : '';
        $status = $_GET['status'] ?? '';
        $vendor_name = $_GET['vendor_name'] ?? '';
        
        $list = DriverWithDrawRequests::select('*')->with('driver');
        if ($from != '') {
            $list = $list->whereDate('created_at', '>=', $from);
        }
        if ($to != '') {
            $list = $list->whereDate('created_at', '<=', $to);
        }
        if ($status != '') {
            $list = $list->where('request_status', $status);
        }
        if ($vendor_name != '') {
            $list = $list->whereHas('driver', function ($query)  use ($vendor_name){
                $query->where('name','ilike', '%' . $vendor_name . '%');
            });
        }
        $list = $list->orderBy('id', 'desc')->paginate(10);
        return view('admin.withdraw.driver_list',compact('list','from','to'));
    }
    public function approveRequestDriver($id,Database $database){
        $data = DriverWithDrawRequests::where(['id'=>$id])->get();
        if($data->count() > 0){
            $data = $data->first();
            $user = User::find($data->user_id);
            DriverWithDrawRequests::where('id',$id)->update([
                'request_status' => 1
            ]);
            $user->wallet_amount = $user->wallet_amount - $data->amount;
            $user->total_driver_withdrowals = $user->total_driver_withdrowals + $data->amount;
            $user->save();
            $w_data = [
                'user_id' => $user->id,
                'wallet_amount' =>$data->amount,
                'pay_type' => 'debited',
                'is_earning' => 1,
                'description' => 'Earnings Withdrawn',
            ];
            wallet_history($w_data);
            

            $title = 'Withdraw Request Approved';
            $notification_id = time();
            $description = "Your withdraw request approved by admin";
            $ntype = 'withdraw_accepted';

            $customer = $user;

            if (!empty($customer->firebase_user_key)) {
                $notification_data["Nottifications/" . $customer->firebase_user_key . "/" . $notification_id] = [
                    "title" => $title,
                    "description" => $description,
                    "notificationType" => $ntype,
                    "createdAt" => gmdate("d-m-Y H:i:s", $notification_id),
                    "user_id" => (string) $user->id,
                    "url" => "",
                    "imageURL" => '',
                    "read" => "0",
                    "seen" => "0",
                ];
                $database->getReference()->update($notification_data);
            }

            if (!empty($customer->user_device_token)) {
                send_single_notification(
                    $customer->user_device_token,
                    [
                        "title" => $title,
                        "body" => $description,
                        "icon" => 'myicon',
                        "sound" => 'default',
                        "click_action" => "EcomNotification"
                    ],
                    [
                        "type" => $ntype,
                        "notificationID" => $notification_id,
                        "user_id" => (string) $user->id,
                        "imageURL" => "",
                    ]
                );
            }
            return redirect()->back()->with('success','Withdraw request updated successfully');
        }else{
            return redirect()->back()->with('error','Withdraw request update faild');
        }
    }
    public function rejectRequestDriver($id){
        DriverWithDrawRequests::where('id',$id)->update([
            'request_status' => 2
        ]);
            return redirect()->back()->with('success','Withdraw request updated successfully');
    }
}
