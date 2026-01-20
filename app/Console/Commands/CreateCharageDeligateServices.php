<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\UserDeligateServices;

class CreateCharageDeligateServices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'create_charge:deligate {id}';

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
        sleep(15);
        $id = $this->argument("id");
        
        $data  =UserDeligateServices::with(['user'])->where(['id'=>$id])->get();
        if($data->count() > 0){
            
            
            $data = $data->first();
            if($data->payment_method == 1 && $data->charge_status == 0){
                $post     = array(
                                 'amount'=>$data->grand_total,
                                 'currency'=>'SAR',
                                 'customer_initiated'=>true,
                                 'threeDSecure'=>true,
                                 'save_card'=>false,
                                 'description'=>"Deligate service Request",
                                 'metadata'=>[
                                        'udf1'=>'Metadata 1'
                                     ],
                                  'reference'=>[
                                        'transaction'=>"txn_".$data->id,
                                        'order'=>'ord_'.$data->id,
                                      ],
                                  'receipt'=>[
                                        'email'=>false,
                                        'sms'=>false
                                      ],
                                  'customer'=>[
                                        'first_name'=> $data->user->name??'test',
                                        'email'=>$data->user->email??'livemarket@yopmail.com',
                                        'phone'=>[
                                                'country_code'=>$data->user->dial_code??'',
                                                'number'=>$data->user->phone??'9876543210'
                                            ]
                                      ],
                                    'merchant'=>[
                                            'id'=>config('global.o_tab_marchent_id')
                                        ],
                                    'source'=>['id'=>$data->o_tab_auth_id],
                                    'post'=>[
                                            'url'=>(string)url('/o_tab_charge_post')
                                        ],
                                    'redirect'=>['url'=>(string)url('/o_tab_deligate_service_success_charge_success')]
                             );
                        
                         $ret = (object)[];
                             $ret = o_tab_payment_create_charge($post);
                             if($ret){
                                 $item= UserDeligateServices::find($data->id);
                                 $item->charge_status = 1;
                                 $item->save();
                             }
                             printr($ret); exit;
                        
            }else{
                echo "not card payment";
            }
        }
        return 0;
    }
}
