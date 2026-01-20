<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DriverSTBPay;
use App\Models\WalletHistory;
use App\Models\User;
use DB;

class STBPayInit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stb_pay_init:driver';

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
        exit; 
        $proccessed_datetime = gmdate('Y-m-d H:i:s', strtotime('-48 hours'));
        $list = WalletHistory::with(['customer'])->whereIn('user_id',User::where(['user_type_id'=>6])->select('id'))->where('created_at','<=',$proccessed_datetime)->where(['is_earning'=>1,'is_earining_processed'=>0])->groupBy('user_id')->select(['user_id',DB::Raw("sum(wallet_amount) as sum_amount")])->get();
        foreach($list as $key){
            $pay = new DriverSTBPay();
            $pay->user_id = $key->user_id;
            $pay->amount = $key->sum_amount;
            $pay->created_at = gmdate('Y-m-d H:i:s');
            $pay->updated_at = gmdate('Y-m-d H:i:s');
            $pay->save();
            
            $CustomerReference = $key->user_id.time();
            $ItemReference = $pay->id;
            
            $data = [
                "PaymentOrderRequestMessage"=> [
                        'CustomerReference'=>(string)$CustomerReference,
                        'Description'=>'driver pay init',
                        'ValueDate'=> gmdate('Y-m-d H:i:s'),
                        'Payments'=>[
                            array(
                                'MobileNumber'=>str_replace("+","",$key->customer->dial_code).$key->customer->phone,//
                                'ItemReference'=>(string)$ItemReference,
                                "Amount"=>$pay->amount
                            )
                        ]
                    ]
            ];
            
            $pay->transaction_input = json_encode($data);
            $pay->client_ref = $CustomerReference;
            $pay->item_ref = $ItemReference;
            $pay->remark = "init trasction to pay function";
            $pay->save();
            
            $pay_resp = stc_bank_pay($data);
            $pay->transaction_output = json_encode($pay_resp);
            $pay->save();
            if($pay_resp && isset($pay_resp->PaymentOrderResponseMessage)){
                $PaymentOrderReference = $pay_resp->PaymentOrderResponseMessage->PaymentOrderReference;
                $pay->payment_order_ref= $PaymentOrderReference;
                $pay->remark = "payment init completed";
                $pay->updated_at = gmdate('Y-m-d H:i:s');
                $pay->transaction_status = 1;
                $pay->save();
                
                $status_inq = [
                    "PaymentOrderInquiryRequestMessage"=> [
                            'CustomerReference'=>(string)$pay->client_ref,
                            'PaymentOrderReference'=>$pay->payment_order_ref,
                            'ItemReference'=> $pay->item_ref
                        ]
                ];
                
                $overview = stc_inq($status_inq);
                if($overview){
                    $wdata = [
                        'user_id' => $key->user_id,
                        'wallet_amount' => $pay->amount,
                        'pay_type' => 'debited',
                        'pay_method' => 0,
                        'is_earning' => 0,
                        'description' => 'Earning Distributed via stb pay',
                    ];
    
                    if ($wallet_ret = wallet_history($wdata)) {
                        $pay->wallet_id = $wallet_ret;
                        $pay->save();
                        
                        //update wallet for initiated transactions 
                        WalletHistory::where(['user_id'=>$key->user_id,'is_earining_processed'=>0])->update(['is_earining_processed'=>1]);
                        
                        $item=User::find($key->user_id);
                        $item->wallet_amount = $item->wallet_amount - $pay->amount ;
                        $item->save();
                    }
                }else{
                    $pay->remark = $pay->remark."------ Status check faild";
                    $pay->save();
                }
            }else{
                $pay->remark = "faild to complete payment init check output response";
                $pay->updated_at = gmdate('Y-m-d H:i:s');
                $pay->save();
            }
        }
        return 0;
    }
}
