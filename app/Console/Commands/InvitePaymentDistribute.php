<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OrderModel;
use App\Models\SettingsModel;
use App\Models\User;
use App\Models\InvitePaymentDistributeHistory;
use App\Models\GymSubscription;
use App\Models\ReservationBooking;
use App\Models\ServiceRequest;
use App\Models\UserTableBookings;
use App\Models\UserDeligateServices;
class InvitePaymentDistribute extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invite_payment:distribute {id} {type}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $type = $this->argument("type");
        $id = $this->argument("id");
        $settings = SettingsModel::first();
        if($type == 'food' || $type == 'ecomerce'){
            $order = OrderModel::with(['user','user.refered_user'])->where(['order_id'=>$id])->get()->first();
            if($order){
                
                if($order->user->is_invite_amount_paid == 0){
                    if(isset($order->user->refered_user) && !empty($order->user->refered_user)){
                        $ref_user = User::find($order->user->refered_user->id);
                        $ref_user->invite_amount_received = $ref_user->invite_amount_received + $settings->invite_amount;
                        $ref_user->save();
                        
                        $order_user = User::find($order->user->id);
                        //$order_user->is_invite_amount_paid=1;
                        $order_user->is_invite_amount_paid=0;
                        $order_user->save();
                        
                        $history = new InvitePaymentDistributeHistory();
                        $history->user_id = $ref_user->id;
                        $history->amount = $settings->invite_amount;
                        $history->order_type = $type;
                        $history->order_id = $id;
                        $history->created_at = gmdate('Y-m-d H:i:s');
                        $history->updated_at = gmdate('Y-m-d H:i:s');
                        $history->save();
                        try{
                            $ref= time();
                            $customer_ref = $ref_user->id.$ref;
                            $mobile =$ref_user->dial_code.$ref_user->phone;
                            $mobile = str_replace("+","",$mobile);
                            $data = [
                                "PaymentOrderRequestMessage"=> [
                                        'CustomerReference'=>(string)$customer_ref,
                                        'Description'=>'invite pay init',
                                        'ValueDate'=> date('Y-m-d'),
                                        'Payments'=>[
                                            array(
                                                'MobileNumber'=>(string)$mobile,//
                                                'ItemReference'=>(string)$ref,
                                                "Amount"=>$settings->invite_amount
                                            )
                                        ]
                                    ]
                            ];
                            $history->payment_order_input = json_encode($data);
                            $history->save();
                            
                            
                            $stc_resp = stc_bank_pay($data);
                            $history->payment_order_response = json_encode($stc_resp);
                            $history->updated_at = gmdate('Y-m-d H:i:s');
                            $history->save();
                            
                            if($stc_resp){
                            
                                
                                if(isset($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference) && $stc_resp->PaymentOrderResponseMessage->PaymentOrderReference != ''){
                                    printr($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference);
                                    //return json_decode($curlResponse);
                                    
                                    $dt=[
                                        "PaymentOrderInquiryRequestMessage"=> [
                                                'CustomerReference'=>(string)$customer_ref,
                                                'PaymentOrderReference'=>$stc_resp->PaymentOrderResponseMessage->PaymentOrderReference,
                                                'ItemReference'=> (string)$ref
                                            ]
                                    ];
                                    
                                    $history->payment_inq_input = json_encode($dt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    
                                    $reyt = stc_inq($dt);
                                    $history->payment_inq_response = json_encode($reyt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    if($reyt){
                                        if(isset($reyt->PaymentOrderInquiryResponseMessage->PaymentOrderReference)){
                                            if(isset($reyt->PaymentOrderInquiryResponseMessage->Payments) && !empty($reyt->PaymentOrderInquiryResponseMessage->Payments)){
                                                $d= $reyt->PaymentOrderInquiryResponseMessage->Payments;
                                                if($d[0]->StatusDesc == 'Paid'){
                                                    $history->remark = "Transaction completed successfully";
                                                    $history->transfer_status = 1;
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                    
                                                    ;
                                                }else{
                                                    $history->remark = "Transaction faild";
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                }
                                            }
                                        }else{
                                            $history->remark = "Faild to retrive PaymentOrderInquiryResponseMessage";
                                            $history->save();
                                        }
                                    }else{
                                        $history->remark = "Payment status check faild";
                                        $history->save();
                                    }
                                }else{
                                    $history->remark = "Faild to retrive payment order ref";
                                    $history->save();
                                }
                            }else{
                                $history->remark = "Payment request faild";
                                $history->save();
                            }
                        } catch (\Exception $e) {
            
                            $history->remark = $e->getMessage();
                            $history->save();
                        }
                        
                       
                    }
                }
            }else{
                echo "no order found";
            }
        }
        
        if($type=='gym'){
            $order = GymSubscription::with(['user','user.refered_user'])->where(['id'=>$id])->get()->first();
            if($order){
                if($order->user->is_invite_amount_paid == 0){
                    if(isset($order->user->refered_user) && !empty($order->user->refered_user)){
                        $ref_user = User::find($order->user->refered_user->id);
                        $ref_user->invite_amount_received = $ref_user->invite_amount_received + $settings->invite_amount;
                        $ref_user->save();
                        
                        $order_user = User::find($order->user->id);
                        //$order_user->is_invite_amount_paid=1;
                        $order_user->is_invite_amount_paid=0;
                        $order_user->save();
                        
                        $history = new InvitePaymentDistributeHistory();
                        $history->user_id = $ref_user->id;
                        $history->amount = $settings->invite_amount;
                        $history->order_type = $type;
                        $history->order_id = $id;
                        $history->created_at = gmdate('Y-m-d H:i:s');
                        $history->updated_at = gmdate('Y-m-d H:i:s');
                        $history->save();
                        try{
                            $ref= time();
                            $customer_ref = $ref_user->id.$ref;
                            $mobile =$ref_user->dial_code.$ref_user->phone;
                            $mobile = str_replace("+","",$mobile);
                            $data = [
                                "PaymentOrderRequestMessage"=> [
                                        'CustomerReference'=>(string)$customer_ref,
                                        'Description'=>'invite pay init',
                                        'ValueDate'=> date('Y-m-d'),
                                        'Payments'=>[
                                            array(
                                                'MobileNumber'=>(string)$mobile,//
                                                'ItemReference'=>(string)$ref,
                                                "Amount"=>$settings->invite_amount
                                            )
                                        ]
                                    ]
                            ];
                            $history->payment_order_input = json_encode($data);
                            $history->save();
                            
                            
                            $stc_resp = stc_bank_pay($data);
                            $history->payment_order_response = json_encode($stc_resp);
                            $history->updated_at = gmdate('Y-m-d H:i:s');
                            $history->save();
                            
                            if($stc_resp){
                            
                                
                                if(isset($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference) && $stc_resp->PaymentOrderResponseMessage->PaymentOrderReference != ''){
                                    printr($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference);
                                    //return json_decode($curlResponse);
                                    
                                    $dt=[
                                        "PaymentOrderInquiryRequestMessage"=> [
                                                'CustomerReference'=>(string)$customer_ref,
                                                'PaymentOrderReference'=>$stc_resp->PaymentOrderResponseMessage->PaymentOrderReference,
                                                'ItemReference'=> (string)$ref
                                            ]
                                    ];
                                    
                                    $history->payment_inq_input = json_encode($dt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    
                                    $reyt = stc_inq($dt);
                                    $history->payment_inq_response = json_encode($reyt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    if($reyt){
                                        if(isset($reyt->PaymentOrderInquiryResponseMessage->PaymentOrderReference)){
                                            if(isset($reyt->PaymentOrderInquiryResponseMessage->Payments) && !empty($reyt->PaymentOrderInquiryResponseMessage->Payments)){
                                                $d= $reyt->PaymentOrderInquiryResponseMessage->Payments;
                                                if($d[0]->StatusDesc == 'Paid'){
                                                    $history->remark = "Transaction completed successfully";
                                                    $history->transfer_status = 1;
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                    
                                                    ;
                                                }else{
                                                    $history->remark = "Transaction faild";
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                }
                                            }
                                        }else{
                                            $history->remark = "Faild to retrive PaymentOrderInquiryResponseMessage";
                                            $history->save();
                                        }
                                    }else{
                                        $history->remark = "Payment status check faild";
                                        $history->save();
                                    }
                                }else{
                                    $history->remark = "Faild to retrive payment order ref";
                                    $history->save();
                                }
                            }else{
                                $history->remark = "Payment request faild";
                                $history->save();
                            }
                        } catch (\Exception $e) {
            
                            $history->remark = $e->getMessage();
                            $history->save();
                        }
                        
                       
                    }
                }
            }
        }
        
        if($type=='playground'||$type=='hotel'||$type=='chalet'){
            $order = ReservationBooking::with(['user','user.refered_user'])->where(['id'=>$id])->get()->first();
            if($order){
                if($order->user->is_invite_amount_paid == 0){
                    if(isset($order->user->refered_user) && !empty($order->user->refered_user)){
                        $ref_user = User::find($order->user->refered_user->id);
                        $ref_user->invite_amount_received = $ref_user->invite_amount_received + $settings->invite_amount;
                        $ref_user->save();
                        
                        $order_user = User::find($order->user->id);
                        //$order_user->is_invite_amount_paid=1;
                        $order_user->is_invite_amount_paid=0;
                        $order_user->save();
                        
                        $history = new InvitePaymentDistributeHistory();
                        $history->user_id = $ref_user->id;
                        $history->amount = $settings->invite_amount;
                        $history->order_type = $type;
                        $history->order_id = $id;
                        $history->created_at = gmdate('Y-m-d H:i:s');
                        $history->updated_at = gmdate('Y-m-d H:i:s');
                        $history->save();
                        try{
                            $ref= time();
                            $customer_ref = $ref_user->id.$ref;
                            $mobile =$ref_user->dial_code.$ref_user->phone;
                            $mobile = str_replace("+","",$mobile);
                            $data = [
                                "PaymentOrderRequestMessage"=> [
                                        'CustomerReference'=>(string)$customer_ref,
                                        'Description'=>'invite pay init',
                                        'ValueDate'=> date('Y-m-d'),
                                        'Payments'=>[
                                            array(
                                                'MobileNumber'=>(string)$mobile,//
                                                'ItemReference'=>(string)$ref,
                                                "Amount"=>$settings->invite_amount
                                            )
                                        ]
                                    ]
                            ];
                            $history->payment_order_input = json_encode($data);
                            $history->save();
                            
                            
                            $stc_resp = stc_bank_pay($data);
                            $history->payment_order_response = json_encode($stc_resp);
                            $history->updated_at = gmdate('Y-m-d H:i:s');
                            $history->save();
                            
                            if($stc_resp){
                            
                                
                                if(isset($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference) && $stc_resp->PaymentOrderResponseMessage->PaymentOrderReference != ''){
                                    printr($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference);
                                    //return json_decode($curlResponse);
                                    
                                    $dt=[
                                        "PaymentOrderInquiryRequestMessage"=> [
                                                'CustomerReference'=>(string)$customer_ref,
                                                'PaymentOrderReference'=>$stc_resp->PaymentOrderResponseMessage->PaymentOrderReference,
                                                'ItemReference'=> (string)$ref
                                            ]
                                    ];
                                    
                                    $history->payment_inq_input = json_encode($dt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    
                                    $reyt = stc_inq($dt);
                                    $history->payment_inq_response = json_encode($reyt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    if($reyt){
                                        if(isset($reyt->PaymentOrderInquiryResponseMessage->PaymentOrderReference)){
                                            if(isset($reyt->PaymentOrderInquiryResponseMessage->Payments) && !empty($reyt->PaymentOrderInquiryResponseMessage->Payments)){
                                                $d= $reyt->PaymentOrderInquiryResponseMessage->Payments;
                                                if($d[0]->StatusDesc == 'Paid'){
                                                    $history->remark = "Transaction completed successfully";
                                                    $history->transfer_status = 1;
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                    
                                                    ;
                                                }else{
                                                    $history->remark = "Transaction faild";
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                }
                                            }
                                        }else{
                                            $history->remark = "Faild to retrive PaymentOrderInquiryResponseMessage";
                                            $history->save();
                                        }
                                    }else{
                                        $history->remark = "Payment status check faild";
                                        $history->save();
                                    }
                                }else{
                                    $history->remark = "Faild to retrive payment order ref";
                                    $history->save();
                                }
                            }else{
                                $history->remark = "Payment request faild";
                                $history->save();
                            }
                        } catch (\Exception $e) {
            
                            $history->remark = $e->getMessage();
                            $history->save();
                        }
                        
                       
                    }
                }
            }
        }
        
        
        if($type=='service'){
            $order = ServiceRequest::with(['user','refered_user'])->where(['id'=>$id])->get()->first();
            if($order){
                if($order->user->is_invite_amount_paid == 0){
                    if(isset($order->user->refered_user) && !empty($order->user->refered_user)){
                        $ref_user = User::find($order->user->refered_user->id);
                        $ref_user->invite_amount_received = $ref_user->invite_amount_received + $settings->invite_amount;
                        $ref_user->save();
                        
                        $order_user = User::find($order->user->id);
                        //$order_user->is_invite_amount_paid=1;
                        $order_user->is_invite_amount_paid=0;
                        $order_user->save();
                        
                        $history = new InvitePaymentDistributeHistory();
                        $history->user_id = $ref_user->id;
                        $history->amount = $settings->invite_amount;
                        $history->order_type = $type;
                        $history->order_id = $id;
                        $history->created_at = gmdate('Y-m-d H:i:s');
                        $history->updated_at = gmdate('Y-m-d H:i:s');
                        $history->save();
                        try{
                            $ref= time();
                            $customer_ref = $ref_user->id.$ref;
                            $mobile =$ref_user->dial_code.$ref_user->phone;
                            $mobile = str_replace("+","",$mobile);
                            $data = [
                                "PaymentOrderRequestMessage"=> [
                                        'CustomerReference'=>(string)$customer_ref,
                                        'Description'=>'invite pay init',
                                        'ValueDate'=> date('Y-m-d'),
                                        'Payments'=>[
                                            array(
                                                'MobileNumber'=>(string)$mobile,//
                                                'ItemReference'=>(string)$ref,
                                                "Amount"=>$settings->invite_amount
                                            )
                                        ]
                                    ]
                            ];
                            $history->payment_order_input = json_encode($data);
                            $history->save();
                            
                            
                            $stc_resp = stc_bank_pay($data);
                            $history->payment_order_response = json_encode($stc_resp);
                            $history->updated_at = gmdate('Y-m-d H:i:s');
                            $history->save();
                            
                            if($stc_resp){
                            
                                
                                if(isset($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference) && $stc_resp->PaymentOrderResponseMessage->PaymentOrderReference != ''){
                                    printr($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference);
                                    //return json_decode($curlResponse);
                                    
                                    $dt=[
                                        "PaymentOrderInquiryRequestMessage"=> [
                                                'CustomerReference'=>(string)$customer_ref,
                                                'PaymentOrderReference'=>$stc_resp->PaymentOrderResponseMessage->PaymentOrderReference,
                                                'ItemReference'=> (string)$ref
                                            ]
                                    ];
                                    
                                    $history->payment_inq_input = json_encode($dt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    
                                    $reyt = stc_inq($dt);
                                    $history->payment_inq_response = json_encode($reyt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    if($reyt){
                                        if(isset($reyt->PaymentOrderInquiryResponseMessage->PaymentOrderReference)){
                                            if(isset($reyt->PaymentOrderInquiryResponseMessage->Payments) && !empty($reyt->PaymentOrderInquiryResponseMessage->Payments)){
                                                $d= $reyt->PaymentOrderInquiryResponseMessage->Payments;
                                                if($d[0]->StatusDesc == 'Paid'){
                                                    $history->remark = "Transaction completed successfully";
                                                    $history->transfer_status = 1;
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                    
                                                    ;
                                                }else{
                                                    $history->remark = "Transaction faild";
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                }
                                            }
                                        }else{
                                            $history->remark = "Faild to retrive PaymentOrderInquiryResponseMessage";
                                            $history->save();
                                        }
                                    }else{
                                        $history->remark = "Payment status check faild";
                                        $history->save();
                                    }
                                }else{
                                    $history->remark = "Faild to retrive payment order ref";
                                    $history->save();
                                }
                            }else{
                                $history->remark = "Payment request faild";
                                $history->save();
                            }
                        } catch (\Exception $e) {
            
                            $history->remark = $e->getMessage();
                            $history->save();
                        }
                        
                       
                    }
                }
            }
        }
        
        if($type=='table'){
            $order = UserTableBookings::with(['user','refered_user'])->where(['id'=>$id])->get()->first();
            if($order){
                if($order->user->is_invite_amount_paid == 0){
                    if(isset($order->user->refered_user) && !empty($order->user->refered_user)){
                        $ref_user = User::find($order->user->refered_user->id);
                        $ref_user->invite_amount_received = $ref_user->invite_amount_received + $settings->invite_amount;
                        $ref_user->save();
                        
                        $order_user = User::find($order->user->id);
                        //$order_user->is_invite_amount_paid=1;
                        $order_user->is_invite_amount_paid=0;
                        $order_user->save();
                        
                        $history = new InvitePaymentDistributeHistory();
                        $history->user_id = $ref_user->id;
                        $history->amount = $settings->invite_amount;
                        $history->order_type = $type;
                        $history->order_id = $id;
                        $history->created_at = gmdate('Y-m-d H:i:s');
                        $history->updated_at = gmdate('Y-m-d H:i:s');
                        $history->save();
                        try{
                            $ref= time();
                            $customer_ref = $ref_user->id.$ref;
                            $mobile =$ref_user->dial_code.$ref_user->phone;
                            $mobile = str_replace("+","",$mobile);
                            $data = [
                                "PaymentOrderRequestMessage"=> [
                                        'CustomerReference'=>(string)$customer_ref,
                                        'Description'=>'invite pay init',
                                        'ValueDate'=> date('Y-m-d'),
                                        'Payments'=>[
                                            array(
                                                'MobileNumber'=>(string)$mobile,//
                                                'ItemReference'=>(string)$ref,
                                                "Amount"=>$settings->invite_amount
                                            )
                                        ]
                                    ]
                            ];
                            $history->payment_order_input = json_encode($data);
                            $history->save();
                            
                            
                            $stc_resp = stc_bank_pay($data);
                            $history->payment_order_response = json_encode($stc_resp);
                            $history->updated_at = gmdate('Y-m-d H:i:s');
                            $history->save();
                            
                            if($stc_resp){
                            
                                
                                if(isset($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference) && $stc_resp->PaymentOrderResponseMessage->PaymentOrderReference != ''){
                                    printr($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference);
                                    //return json_decode($curlResponse);
                                    
                                    $dt=[
                                        "PaymentOrderInquiryRequestMessage"=> [
                                                'CustomerReference'=>(string)$customer_ref,
                                                'PaymentOrderReference'=>$stc_resp->PaymentOrderResponseMessage->PaymentOrderReference,
                                                'ItemReference'=> (string)$ref
                                            ]
                                    ];
                                    
                                    $history->payment_inq_input = json_encode($dt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    
                                    $reyt = stc_inq($dt);
                                    $history->payment_inq_response = json_encode($reyt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    if($reyt){
                                        if(isset($reyt->PaymentOrderInquiryResponseMessage->PaymentOrderReference)){
                                            if(isset($reyt->PaymentOrderInquiryResponseMessage->Payments) && !empty($reyt->PaymentOrderInquiryResponseMessage->Payments)){
                                                $d= $reyt->PaymentOrderInquiryResponseMessage->Payments;
                                                if($d[0]->StatusDesc == 'Paid'){
                                                    $history->remark = "Transaction completed successfully";
                                                    $history->transfer_status = 1;
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                    
                                                    ;
                                                }else{
                                                    $history->remark = "Transaction faild";
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                }
                                            }
                                        }else{
                                            $history->remark = "Faild to retrive PaymentOrderInquiryResponseMessage";
                                            $history->save();
                                        }
                                    }else{
                                        $history->remark = "Payment status check faild";
                                        $history->save();
                                    }
                                }else{
                                    $history->remark = "Faild to retrive payment order ref";
                                    $history->save();
                                }
                            }else{
                                $history->remark = "Payment request faild";
                                $history->save();
                            }
                        } catch (\Exception $e) {
            
                            $history->remark = $e->getMessage();
                            $history->save();
                        }
                        
                       
                    }
                }
            }
        }
        
        if($type=='deligate'){
            $order = UserDeligateServices::with(['user','user.refered_user'])->where(['id'=>$id])->get()->first();
            if($order){
                if($order->user->is_invite_amount_paid == 0){
                    if(isset($order->user->refered_user) && !empty($order->user->refered_user)){
                        $ref_user = User::find($order->user->refered_user->id);
                        $ref_user->invite_amount_received = $ref_user->invite_amount_received + $settings->invite_amount;
                        $ref_user->save();
                        
                        $order_user = User::find($order->user->id);
                        //$order_user->is_invite_amount_paid=1;
                        $order_user->is_invite_amount_paid=0;
                        $order_user->save();
                        
                        $history = new InvitePaymentDistributeHistory();
                        $history->user_id = $ref_user->id;
                        $history->amount = $settings->invite_amount;
                        $history->order_type = $type;
                        $history->order_id = $id;
                        $history->created_at = gmdate('Y-m-d H:i:s');
                        $history->updated_at = gmdate('Y-m-d H:i:s');
                        $history->save();
                        try{
                            $ref= time();
                            $customer_ref = $ref_user->id.$ref;
                            $mobile =$ref_user->dial_code.$ref_user->phone;
                            $mobile = str_replace("+","",$mobile);
                            $data = [
                                "PaymentOrderRequestMessage"=> [
                                        'CustomerReference'=>(string)$customer_ref,
                                        'Description'=>'invite pay init',
                                        'ValueDate'=> date('Y-m-d'),
                                        'Payments'=>[
                                            array(
                                                'MobileNumber'=>(string)$mobile,//
                                                'ItemReference'=>(string)$ref,
                                                "Amount"=>$settings->invite_amount
                                            )
                                        ]
                                    ]
                            ];
                            $history->payment_order_input = json_encode($data);
                            $history->save();
                            
                            
                            $stc_resp = stc_bank_pay($data);
                            $history->payment_order_response = json_encode($stc_resp);
                            $history->updated_at = gmdate('Y-m-d H:i:s');
                            $history->save();
                            
                            if($stc_resp){
                            
                                
                                if(isset($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference) && $stc_resp->PaymentOrderResponseMessage->PaymentOrderReference != ''){
                                    printr($stc_resp->PaymentOrderResponseMessage->PaymentOrderReference);
                                    //return json_decode($curlResponse);
                                    
                                    $dt=[
                                        "PaymentOrderInquiryRequestMessage"=> [
                                                'CustomerReference'=>(string)$customer_ref,
                                                'PaymentOrderReference'=>$stc_resp->PaymentOrderResponseMessage->PaymentOrderReference,
                                                'ItemReference'=> (string)$ref
                                            ]
                                    ];
                                    
                                    $history->payment_inq_input = json_encode($dt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    
                                    $reyt = stc_inq($dt);
                                    $history->payment_inq_response = json_encode($reyt);
                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                    $history->save();
                                    if($reyt){
                                        if(isset($reyt->PaymentOrderInquiryResponseMessage->PaymentOrderReference)){
                                            if(isset($reyt->PaymentOrderInquiryResponseMessage->Payments) && !empty($reyt->PaymentOrderInquiryResponseMessage->Payments)){
                                                $d= $reyt->PaymentOrderInquiryResponseMessage->Payments;
                                                if($d[0]->StatusDesc == 'Paid'){
                                                    $history->remark = "Transaction completed successfully";
                                                    $history->transfer_status = 1;
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                    
                                                    ;
                                                }else{
                                                    $history->remark = "Transaction faild";
                                                    $history->updated_at = gmdate('Y-m-d H:i:s');
                                                    $history->save();
                                                }
                                            }
                                        }else{
                                            $history->remark = "Faild to retrive PaymentOrderInquiryResponseMessage";
                                            $history->save();
                                        }
                                    }else{
                                        $history->remark = "Payment status check faild";
                                        $history->save();
                                    }
                                }else{
                                    $history->remark = "Faild to retrive payment order ref";
                                    $history->save();
                                }
                            }else{
                                $history->remark = "Payment request faild";
                                $history->save();
                            }
                        } catch (\Exception $e) {
            
                            $history->remark = $e->getMessage();
                            $history->save();
                        }
                        
                       
                    }
                }
            }
        }
        return 0;
    }
}
