<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\WalletHistory;
use App\Models\STCPayDriverTransfer;

class TransferDriverCommissionToStcpay extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'trasfer_driver_commission:stc_pay';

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
        $list = WalletHistory::with(['user'])->where(['stc_pay_transfer_status'=>0,'is_earning'=>1])->orderBy('id','desc')->get();
        foreach($list as $key){
            $history = new STCPayDriverTransfer();
            $history->user_id = $key->user->id;
            $history->wallet_id = $key->id;
            $history->amount = $key->wallet_amount;
            $history->created_at = gmdate('Y-m-d H:i:s');
            $history->updated_at = gmdate('Y-m-d H:i:s');
            $history->save();
            
            try{
                $ref= time();
                $customer_ref = $key->user->id.$ref;
                $mobile = $key->user->dial_code.$key->user->phone;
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
                                    "Amount"=>$key->wallet_amount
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
                                        
                                        $item = WalletHistory::find($key->id);
                                        $item->stc_pay_transfer_status = 1;
                                        $item->updated_at = gmdate('Y-m-d H:i:s');
                                        $item->save();
                                        
                                        
                                        $user = User::find($item->user_id);
                                        if ($user !== null) {
                                            
                                            
                                                $data = [
                                                    'user_id' => $item->user_id,
                                                    'wallet_amount' => $item->wallet_amount,
                                                    'pay_type' => 'debited',
                                                    'pay_method' => 0,
                                                    'is_earning' => 0,
                                                    'description' => 'Earnings transfered to STC pay',
                                                ];
                            
                                                if (wallet_history($data)) {
                                                    $user->wallet_amount = $user->wallet_amount - $item->wallet_amount;
                                                    $user->total_driver_withdrowals = $user->total_driver_withdrowals + $item->wallet_amount;
                                                    echo "success";
                                                }
                                            
                                        }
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
            //exit;
        }
        return 0;
    }
}
